<?php

namespace Tests\Feature\Admin;

use App\Models\CicilanPinjaman;
use App\Models\ImportLog;
use App\Models\PembayaranAnggota;
use App\Models\Pinjaman;
use App\Models\SimpananAnggota;
use App\Models\TagihanSimpananWajib;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_anggota_biasa_ditolak_403_pada_semua_rute_import(): void
    {
        $anggota = User::query()->where('nomor_anggota', 'K.10.101')->firstOrFail();

        $this->actingAs($anggota)->get(route('admin.import.index'))->assertForbidden();
        $this->actingAs($anggota)->get(route('admin.import.template', ['jenis' => 'ANGGOTA_SW', 'format' => 'csv']))->assertForbidden();
    }

    public function test_admin_dapat_mengunduh_template_xlsx_dan_csv(): void
    {
        $admin = User::query()->where('nomor_anggota', 'K.10.001')->firstOrFail();

        foreach (['ANGGOTA_SW', 'PIUTANG', 'KAS_USAHA', 'PEMBAYARAN'] as $jenis) {
            $csvRes = $this->actingAs($admin)->get(route('admin.import.template', ['jenis' => $jenis, 'format' => 'csv']));
            $csvRes->assertOk();
            $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('Content-Type'));

            $xlsxRes = $this->actingAs($admin)->get(route('admin.import.template', ['jenis' => $jenis, 'format' => 'xlsx']));
            $xlsxRes->assertOk();
            $this->assertStringContainsString('spreadsheetml.sheet', (string) $xlsxRes->headers->get('Content-Type'));
        }
    }

    public function test_import_csv_anggota_delimiter_titik_koma_bom_melakukan_dry_run_lalu_commit_idempoten(): void
    {
        $admin = User::query()->where('nomor_anggota', 'K.10.001')->firstOrFail();
        $jumlahAwal = User::query()->count();

        // Simulasi CSV hasil ekspor Excel Indonesia (UTF-8 BOM + delimiter `;`)
        $csvContent = "\xEF\xBB\xBF"
            ."nomor_anggota;nama_lengkap;no_hp;peran;status;wajib_simpanan;tanggal_gabung;tanggal_keluar;nominal_simpanan_pokok;status_simpanan_pokok;saldo_sw_awal\n"
            ."K.30.001;Rudi Hartono;+62 813-5555-0001;ANGGOTA;AKTIF;YA;2024-01-10;;100000;LUNAS;2500000\n"
            ."K.30.002;Maya Sari;;ANGGOTA;AKTIF;YA;15/02/2024;;100000;BELUM_BAYAR;1.000.000\n";

        $file = UploadedFile::fake()->createWithContent('anggota_indo.csv', $csvContent);

        // 1. Tahap Preview (Dry-Run) -> tidak boleh ada data ditulis ke DB
        $previewRes = $this->actingAs($admin)->post(route('admin.import.preview'), [
            'jenis_import' => ImportLog::JENIS_ANGGOTA_SW,
            'mode_import' => 'MIGRASI',
            'periode_tutup_buku' => '202611',
            'file' => $file,
        ]);

        $previewRes->assertOk();
        $previewRes->assertSee('Siap Diproses (0 Error)');
        $previewRes->assertSee('Rudi Hartono');
        $this->assertSame($jumlahAwal, User::query()->count());

        $token = $previewRes->viewData('preview')['token'];

        // 2. Tahap Commit
        $commitRes = $this->actingAs($admin)->post(route('admin.import.commit'), [
            'token' => $token,
        ]);

        $log = ImportLog::query()->first();
        $this->assertNotNull($log);
        $this->assertSame(2, $log->baris_dibuat);
        $this->assertSame(ImportLog::STATUS_SELESAI, $log->status);
        $commitRes->assertRedirect(route('admin.import.logs.show', $log));

        $this->assertSame($jumlahAwal + 2, User::query()->count());
        $rudi = User::query()->where('nomor_anggota', 'K.30.001')->firstOrFail();
        $this->assertSame('081355550001', $rudi->no_hp);
        $this->assertSame('2500000.00', (string) SimpananAnggota::query()->where('anggota_id', $rudi->id)->firstOrFail()->saldo_sw_awal);

        $maya = User::query()->where('nomor_anggota', 'K.30.002')->firstOrFail();
        $this->assertTrue(str_starts_with($maya->no_hp, '08000'));
        $this->assertSame('1000000.00', (string) SimpananAnggota::query()->where('anggota_id', $maya->id)->firstOrFail()->saldo_sw_awal);

        // 3. Pastikan token satu-kali-pakai tidak bisa dipakai ulang (anti-double-submit)
        $this->actingAs($admin)
            ->post(route('admin.import.commit'), ['token' => $token])
            ->assertSessionHasErrors('token');

        // 4. Halaman detail audit log dapat dibuka
        $this->actingAs($admin)
            ->get(route('admin.import.logs.show', $log))
            ->assertOk()
            ->assertSee('anggota_indo.csv');
    }

    public function test_strict_mode_memblokir_commit_saat_terdapat_baris_error_dan_menyediakan_error_csv(): void
    {
        $admin = User::query()->where('nomor_anggota', 'K.10.001')->firstOrFail();

        $csvContent = "tanggal_transaksi,jenis_arus,kategori,nominal,keterangan,kode_referensi\n"
            ."2026-12-01,INVALID_ARUS,USAHA_WARUNG,500,Nominal & arus salah,KAS-ERR-1\n";

        $file = UploadedFile::fake()->createWithContent('kas_salah.csv', $csvContent);

        $previewRes = $this->actingAs($admin)->post(route('admin.import.preview'), [
            'jenis_import' => ImportLog::JENIS_KAS_USAHA,
            'file' => $file,
        ]);

        $previewRes->assertOk();
        $previewRes->assertSee('Strict Mode:');
        $token = $previewRes->viewData('preview')['token'];

        // Commit wajib ditolak
        $this->actingAs($admin)
            ->post(route('admin.import.commit'), ['token' => $token])
            ->assertSessionHasErrors('token');

        // Error CSV dapat diunduh
        $errRes = $this->actingAs($admin)->get(route('admin.import.errors', $token));
        $errRes->assertOk();
        $this->assertStringContainsString('text/csv', (string) $errRes->headers->get('Content-Type'));
    }

    public function test_import_csv_kas_usaha_dan_setoran_pembayaran_massal_berhasil_sinkron(): void
    {
        $admin = User::query()->where('nomor_anggota', 'K.10.001')->firstOrFail();
        $hendra = User::query()->where('nomor_anggota', 'K.10.104')->firstOrFail();

        // A. Import Kas Usaha CSV
        $kasCsv = "tanggal_transaksi,jenis_arus,kategori,nominal,keterangan,kode_referensi\n"
            ."2026-12-01,MASUK,USAHA_WARUNG,1500000,Omzet warung minggu 1,KAS-TEST-IMP-1\n"
            ."2026-12-02,KELUAR,BIAYA_OPERASIONAL,250000,Beli kertas struk,KAS-TEST-IMP-2\n";

        $prevKas = $this->actingAs($admin)->post(route('admin.import.preview'), [
            'jenis_import' => ImportLog::JENIS_KAS_USAHA,
            'file' => UploadedFile::fake()->createWithContent('kas.csv', $kasCsv),
        ]);
        $this->actingAs($admin)->post(route('admin.import.commit'), ['token' => $prevKas->viewData('preview')['token']])
            ->assertRedirect();

        $this->assertDatabaseHas('transaksi_kas_usaha', ['nomor_transaksi' => 'KAS-TEST-IMP-1', 'nominal' => '1500000.00']);
        $this->assertDatabaseHas('transaksi_kas_usaha', ['nomor_transaksi' => 'KAS-TEST-IMP-2', 'nominal' => '250000.00']);

        // Re-import file sama -> dilewati (idempoten)
        $prevKas2 = $this->actingAs($admin)->post(route('admin.import.preview'), [
            'jenis_import' => ImportLog::JENIS_KAS_USAHA,
            'file' => UploadedFile::fake()->createWithContent('kas.csv', $kasCsv),
        ]);
        $this->assertSame(2, $prevKas2->viewData('preview')['summary']['akan_dilewati']);

        // B. Import Setoran Pembayaran Massal CSV (2 baris untuk anggota/tanggal/metode sama -> 1 struk!)
        $payCsv = "tanggal_bayar,nomor_anggota,metode_bayar,jenis_pembayaran,referensi,nominal_bayar,catatan\n"
            ."2026-12-28,K.10.104,TRANSFER,SIMPANAN_WAJIB,202612,50000,SW Advance Des\n"
            ."2026-12-28,K.10.104,TRANSFER,CICILAN_PINJAMAN,PJM-MIG-2026-001,250000,Pelunasan cicilan tertua\n";

        $countPayBefore = PembayaranAnggota::query()->count();
        $prevPay = $this->actingAs($admin)->post(route('admin.import.preview'), [
            'jenis_import' => ImportLog::JENIS_PEMBAYARAN,
            'file' => UploadedFile::fake()->createWithContent('setoran.csv', $payCsv),
        ]);
        $prevPay->assertOk();
        $this->assertSame(1, $prevPay->viewData('preview')['summary']['jumlah_struk']);

        $this->actingAs($admin)->post(route('admin.import.commit'), ['token' => $prevPay->viewData('preview')['token']])
            ->assertRedirect();

        $this->assertSame($countPayBefore + 1, PembayaranAnggota::query()->count());
        $this->assertDatabaseHas('tagihan_simpanan_wajib', [
            'anggota_id' => $hendra->id,
            'periode' => '202612',
            'status' => TagihanSimpananWajib::STATUS_LUNAS,
        ]);
    }

    public function test_import_workbook_multi_sheet_melalui_web_berhasil(): void
    {
        $admin = User::query()->where('nomor_anggota', 'K.10.001')->firstOrFail();

        $spreadsheet = new Spreadsheet;
        $sheetA = $spreadsheet->getActiveSheet();
        $sheetA->setTitle('Anggota_sw');
        $sheetA->fromArray([
            ['nomor_anggota', 'nama_lengkap', 'no_hp', 'status', 'saldo_sw_awal'],
            ['K.50.001', 'Anggota Workbook', '081900005001', 'AKTIF', 500000],
        ]);
        $sheetP = $spreadsheet->createSheet();
        $sheetP->setTitle('Piutang');
        $sheetP->fromArray([
            ['nomor_pinjaman', 'nomor_anggota', 'jenis_pinjaman', 'nama_barang', 'pokok_pinjaman', 'persen_margin', 'sisa_tagihan', 'sisa_tenor', 'tanggal_cair'],
            ['PJM-WB-001', 'K.50.001', 'UANG', '', 1000000, 0, 1000000, 4, '2026-12-01'],
        ]);

        $tmpPath = tempnam(sys_get_temp_dir(), 'wb_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);
        $content = file_get_contents($tmpPath);
        @unlink($tmpPath);

        $file = UploadedFile::fake()->createWithContent('workbook.xlsx', $content);
        $prevRes = $this->actingAs($admin)->post(route('admin.import.preview'), [
            'jenis_import' => ImportLog::JENIS_WORKBOOK,
            'file' => $file,
        ]);
        $prevRes->assertOk();
        $prevRes->assertSee('Siap Diproses (0 Error)');

        $this->actingAs($admin)->post(route('admin.import.commit'), ['token' => $prevRes->viewData('preview')['token']])
            ->assertRedirect();

        $pinjaman = Pinjaman::query()->where('nomor_pinjaman', 'PJM-WB-001')->firstOrFail();
        $this->assertTrue($pinjaman->is_migrasi);
        $this->assertSame(4, CicilanPinjaman::query()->where('pinjaman_id', $pinjaman->id)->count());
    }
}
