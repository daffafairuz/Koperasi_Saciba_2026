<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class LaporanExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_anggota_biasa_ditolak_403_pada_pusat_laporan(): void
    {
        $anggota = User::query()->where('nomor_anggota', 'K.10.101')->firstOrFail();

        $this->actingAs($anggota)->get(route('admin.laporan.index'))->assertForbidden();
        $this->actingAs($anggota)->get(route('admin.laporan.export', 'tutup-buku'))->assertForbidden();
    }

    public function test_halaman_laporan_dapat_diakses_dan_semua_6_laporan_xlsx_valid(): void
    {
        $admin = User::query()->where('nomor_anggota', 'K.10.001')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.laporan.index'))
            ->assertOk()
            ->assertSee('Laporan Tutup Buku (Multi-Sheet)');

        $expectedSheets = [
            'anggota-simpanan' => 1,
            'tagihan-sw' => 2,
            'pinjaman' => 2,
            'pembayaran' => 2,
            'kas-usaha' => 1,
            'tutup-buku' => 6,
        ];

        foreach ($expectedSheets as $jenis => $sheetCount) {
            $res = $this->actingAs($admin)->get(route('admin.laporan.export', ['jenis' => $jenis, 'format' => 'xlsx']));
            $res->assertOk();
            $this->assertStringContainsString('spreadsheetml.sheet', (string) $res->headers->get('Content-Type'));

            $content = $res->streamedContent();
            $tmpFile = tempnam(sys_get_temp_dir(), 'exp_').'.xlsx';
            file_put_contents($tmpFile, $content);

            $spreadsheet = IOFactory::load($tmpFile);
            @unlink($tmpFile);

            $this->assertSame($sheetCount, $spreadsheet->getSheetCount(), "Jumlah sheet {$jenis} tidak sesuai.");
        }
    }

    public function test_export_csv_menyertakan_utf8_bom_dan_menyanitasi_formula_injection(): void
    {
        $admin = User::query()->where('nomor_anggota', 'K.10.001')->firstOrFail();

        // Sisipkan teks berbahaya diawali '=' untuk menguji mitigasi Formula Injection
        $siti = User::query()->where('nomor_anggota', 'K.10.101')->firstOrFail();
        $siti->update(['nama_lengkap' => '=SUM(1+1) Siti']);

        $res = $this->actingAs($admin)->get(route('admin.laporan.export', [
            'jenis' => 'anggota-simpanan',
            'format' => 'csv',
        ]));

        $res->assertOk();
        $csv = $res->streamedContent();

        $this->assertTrue(str_starts_with($csv, "\xEF\xBB\xBF"));
        $this->assertStringContainsString("'=SUM(1+1) Siti", $csv);
    }
}
