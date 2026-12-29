<?php

namespace App\Services\Import\Handlers;

use App\Models\CicilanPinjaman;
use App\Models\PengaturanKoperasi;
use App\Models\Pinjaman;
use App\Models\User;
use App\Services\Import\SpreadsheetReaderService;
use App\Services\KasKoperasiService;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PiutangImportHandler
{
    /** @var array<string, string> */
    public const array COLUMNS = [
        'nomor_pinjaman' => 'A',
        'nomor_anggota' => 'B',
        'jenis_pinjaman' => 'C',
        'nama_barang' => 'D',
        'pokok_pinjaman' => 'E',
        'persen_margin' => 'F',
        'sisa_tagihan' => 'G',
        'sisa_tenor' => 'H',
        'tanggal_cair' => 'I',
        'keterangan' => 'J',
    ];

    /** @var array<string, list<string>> */
    public const array HEADER_ALIASES = [
        'nomor_pinjaman' => ['nomor_pinjaman', 'no_pinjaman', 'kode_pinjaman'],
        'nomor_anggota' => ['nomor_anggota', 'no_anggota'],
        'jenis_pinjaman' => ['jenis_pinjaman', 'jenis'],
        'nama_barang' => ['nama_barang', 'barang', 'spesifikasi'],
        'pokok_pinjaman' => ['pokok_pinjaman', 'pokok'],
        'persen_margin' => ['persen_margin', 'margin', 'margin_persen'],
        'sisa_tagihan' => ['sisa_tagihan', 'sisa_piutang', 'sisa'],
        'sisa_tenor' => ['sisa_tenor', 'tenor', 'tenor_bulan'],
        'tanggal_cair' => ['tanggal_cair', 'tgl_cair'],
        'keterangan' => ['keterangan', 'catatan'],
    ];

    public function __construct(
        private readonly SpreadsheetReaderService $reader,
        private readonly KasKoperasiService $kasKoperasiService,
    ) {}

    /**
     * @param  array{tanggal_cut_off?: string, known_anggota_nomors?: list<string>}  $options
     * @return array{rows: list<array<string, mixed>>, summary: array<string, mixed>, errors: list<array{row: int, field: string, message: string}>}
     */
    public function preview(Worksheet $sheet, array $options = []): array
    {
        $tanggalDefault = isset($options['tanggal_cut_off']) && $options['tanggal_cut_off'] !== ''
            ? Carbon::parse((string) $options['tanggal_cut_off'])
            : now();
        $knownAnggotaNomors = array_flip($options['known_anggota_nomors'] ?? []);

        $pengaturan = PengaturanKoperasi::query()->latest('diperbarui_pada')->latest('created_at')->first();
        $marginBarangBase = (float) ($pengaturan?->persen_margin_barang ?? 15.00);

        $existingAnggota = User::query()->pluck('nama_lengkap', 'nomor_anggota')->all();
        $existingPinjaman = Pinjaman::query()->pluck('id', 'nomor_pinjaman')->all();

        $rawRows = $this->reader->extractRows($sheet, self::COLUMNS, self::HEADER_ALIASES);

        $rows = [];
        $errors = [];
        $seenNomor = [];
        $countCreate = 0;
        $countSkip = 0;
        $countError = 0;
        $totalPiutangCents = 0;
        $totalCicilan = 0;

        foreach ($rawRows as $entry) {
            $rowNum = $entry['row'];
            $d = $entry['data'];
            $rowErrors = [];
            $rowWarnings = [];

            $nomorAnggota = $this->reader->cleanString($d['nomor_anggota'] ?? null);
            if ($nomorAnggota === '') {
                $rowErrors[] = 'Kolom nomor_anggota wajib diisi.';
            } elseif (! isset($existingAnggota[$nomorAnggota]) && ! isset($knownAnggotaNomors[$nomorAnggota])) {
                $rowErrors[] = "Anggota dengan nomor '{$nomorAnggota}' tidak ditemukan di database.";
            }

            $nomorPinjaman = $this->reader->cleanString($d['nomor_pinjaman'] ?? null);
            if ($nomorPinjaman === '') {
                $kodeBersih = preg_replace('/[^A-Za-z0-9]/', '', $nomorAnggota) ?: 'AGT';
                $nomorPinjaman = 'PJM-MIG-'.strtoupper($kodeBersih).'-'.str_pad((string) $rowNum, 3, '0', STR_PAD_LEFT);
            }

            if (isset($seenNomor[$nomorPinjaman])) {
                $rowErrors[] = "nomor_pinjaman '{$nomorPinjaman}' duplikat dengan baris {$seenNomor[$nomorPinjaman]}.";
            } else {
                $seenNomor[$nomorPinjaman] = $rowNum;
            }

            $alreadyExists = isset($existingPinjaman[$nomorPinjaman]);

            $jenisRaw = strtoupper($this->reader->cleanString($d['jenis_pinjaman'] ?? null));
            $jenisPinjaman = $jenisRaw === Pinjaman::JENIS_BARANG ? Pinjaman::JENIS_BARANG : ($jenisRaw === Pinjaman::JENIS_UANG ? Pinjaman::JENIS_UANG : '');
            if ($jenisPinjaman === '') {
                $rowErrors[] = "jenis_pinjaman '{$jenisRaw}' tidak valid (gunakan UANG atau BARANG).";
                $jenisPinjaman = Pinjaman::JENIS_UANG;
            }

            $namaBarang = $jenisPinjaman === Pinjaman::JENIS_BARANG ? $this->reader->cleanString($d['nama_barang'] ?? null) : null;
            if ($jenisPinjaman === Pinjaman::JENIS_BARANG && ($namaBarang === null || $namaBarang === '')) {
                $namaBarang = 'Pinjaman Barang Migrasi';
                $rowWarnings[] = 'nama_barang kosong — diisi otomatis "Pinjaman Barang Migrasi".';
            }

            $sisaTagihanCents = $this->kasKoperasiService->toCents($this->reader->parseNumericValue($d['sisa_tagihan'] ?? null));
            if ($sisaTagihanCents <= 0) {
                $rowErrors[] = 'sisa_tagihan wajib lebih dari Rp 0.';
            }

            $pokokVal = $this->reader->parseNumericValue($d['pokok_pinjaman'] ?? null);
            $pokokCents = $pokokVal > 0 ? $this->kasKoperasiService->toCents($pokokVal) : max(0, $sisaTagihanCents);

            $sisaTenor = (int) round($this->reader->parseNumericValue($d['sisa_tenor'] ?? null));
            if ($sisaTenor < 1 || $sisaTenor > 60) {
                $rowErrors[] = "sisa_tenor ({$sisaTenor}) harus berada di rentang 1 s.d. 60 bulan.";
                $sisaTenor = max(1, min(60, $sisaTenor));
            }

            $marginRaw = $this->reader->cleanString($d['persen_margin'] ?? null);
            if ($marginRaw !== '') {
                $persenMargin = max(0.0, $this->reader->parseNumericValue($d['persen_margin'] ?? null));
            } else {
                $persenMargin = $jenisPinjaman === Pinjaman::JENIS_BARANG
                    ? ($sisaTenor > 10 ? $marginBarangBase * 2 : $marginBarangBase)
                    : 0.0;
            }

            $tanggalCair = $this->reader->parseDateValue($d['tanggal_cair'] ?? null) ?? $tanggalDefault->copy();
            $keterangan = $this->reader->cleanString($d['keterangan'] ?? null);
            $keterangan = $keterangan !== '' ? mb_substr($keterangan, 0, 500) : null;

            $action = $rowErrors !== [] ? 'ERROR' : ($alreadyExists ? 'SKIP' : 'CREATE');

            if ($action === 'ERROR') {
                $countError++;
                foreach ($rowErrors as $msg) {
                    $errors[] = ['row' => $rowNum, 'field' => 'piutang', 'message' => $msg];
                }
            } elseif ($action === 'SKIP') {
                $countSkip++;
                $rowWarnings[] = "Kontrak '{$nomorPinjaman}' sudah terdaftar (akan dilewati / idempoten).";
            } else {
                $countCreate++;
                $totalPiutangCents += $sisaTagihanCents;
                $totalCicilan += $sisaTenor;
            }

            $rows[] = [
                'row' => $rowNum,
                'action' => $action,
                'errors' => $rowErrors,
                'warnings' => $rowWarnings,
                'normalized' => [
                    'nomor_pinjaman' => $nomorPinjaman,
                    'nomor_anggota' => $nomorAnggota,
                    'jenis_pinjaman' => $jenisPinjaman,
                    'nama_barang' => $namaBarang,
                    'pokok_cents' => $pokokCents,
                    'persen_margin' => $persenMargin,
                    'sisa_tagihan_cents' => $sisaTagihanCents,
                    'sisa_tenor' => $sisaTenor,
                    'tanggal_cair' => $tanggalCair->toDateString(),
                    'keterangan' => $keterangan,
                ],
                'display' => [
                    'No. Pinjaman' => $nomorPinjaman,
                    'Anggota' => $nomorAnggota.' — '.($existingAnggota[$nomorAnggota] ?? 'Baru di Sheet'),
                    'Jenis' => $jenisPinjaman.($namaBarang ? " ({$namaBarang})" : ''),
                    'Sisa Tagihan' => format_rupiah($sisaTagihanCents / 100),
                    'Tenor' => "{$sisaTenor} bln",
                    'Margin' => number_format($persenMargin, 2, ',', '.').'%',
                ],
            ];
        }

        return [
            'rows' => $rows,
            'errors' => $errors,
            'summary' => [
                'total_baris' => count($rows),
                'akan_dibuat' => $countCreate,
                'akan_diperbarui' => 0,
                'akan_dilewati' => $countSkip,
                'error' => $countError,
                'total_piutang_cents' => $totalPiutangCents,
                'total_piutang_label' => format_rupiah($totalPiutangCents / 100),
                'total_cicilan_baru' => $totalCicilan,
            ],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  array{tanggal_cut_off?: string}  $options
     * @return array{dibuat: int, dilewati: int, cicilan_baru: int, total_piutang_cents: int}
     */
    public function commit(array $rows, User $admin, array $options = []): array
    {
        $tanggalDefault = isset($options['tanggal_cut_off']) && $options['tanggal_cut_off'] !== ''
            ? Carbon::parse((string) $options['tanggal_cut_off'])
            : now();

        $dibuat = 0;
        $dilewati = 0;
        $cicilanBaru = 0;
        $totalPiutangCents = 0;

        foreach ($rows as $entry) {
            if (in_array($entry['action'] ?? '', ['ERROR', 'SKIP'], true)) {
                $dilewati++;

                continue;
            }

            $n = $entry['normalized'];
            $anggota = User::query()->where('nomor_anggota', $n['nomor_anggota'])->first();
            if ($anggota === null) {
                $dilewati++;

                continue;
            }

            $sisaTagihanCents = $n['sisa_tagihan_cents'];
            $sisaTenor = $n['sisa_tenor'];
            $cicilanDasarCents = intdiv($sisaTagihanCents, $sisaTenor);
            $cicilanTerakhirCents = $sisaTagihanCents - ($cicilanDasarCents * ($sisaTenor - 1));

            $pinjaman = Pinjaman::query()->firstOrCreate(
                ['nomor_pinjaman' => $n['nomor_pinjaman']],
                [
                    'anggota_id' => $anggota->id,
                    'jenis_pinjaman' => $n['jenis_pinjaman'],
                    'nama_barang' => $n['nama_barang'],
                    'pokok_pinjaman' => $this->kasKoperasiService->formatCents($n['pokok_cents']),
                    'persen_margin' => number_format((float) $n['persen_margin'], 2, '.', ''),
                    'total_tagihan' => $this->kasKoperasiService->formatCents($sisaTagihanCents),
                    'sisa_tagihan' => $this->kasKoperasiService->formatCents($sisaTagihanCents),
                    'tenor_bulan' => $sisaTenor,
                    'cicilan_per_bulan' => $this->kasKoperasiService->formatCents($cicilanDasarCents),
                    'status' => Pinjaman::STATUS_BERJALAN,
                    'tanggal_cair' => $n['tanggal_cair'],
                    'is_migrasi' => true,
                    'keterangan' => $n['keterangan'],
                    'dicairkan_oleh' => $admin->id,
                ],
            );

            if (! $pinjaman->wasRecentlyCreated) {
                $dilewati++;

                continue;
            }

            for ($cicilanKe = 1; $cicilanKe <= $sisaTenor; $cicilanKe++) {
                $nominalCicilanCents = $cicilanKe === $sisaTenor ? $cicilanTerakhirCents : $cicilanDasarCents;

                CicilanPinjaman::query()->firstOrCreate(
                    ['pinjaman_id' => $pinjaman->id, 'cicilan_ke' => $cicilanKe],
                    [
                        'jatuh_tempo' => $tanggalDefault->copy()->addMonthsNoOverflow($cicilanKe - 1)->day(10)->toDateString(),
                        'nominal_tagihan' => $this->kasKoperasiService->formatCents($nominalCicilanCents),
                        'nominal_terbayar' => '0.00',
                        'status' => CicilanPinjaman::STATUS_BELUM_BAYAR,
                        'tanggal_bayar' => null,
                    ],
                );
                $cicilanBaru++;
            }

            $dibuat++;
            $totalPiutangCents += $sisaTagihanCents;
        }

        return [
            'dibuat' => $dibuat,
            'dilewati' => $dilewati,
            'cicilan_baru' => $cicilanBaru,
            'total_piutang_cents' => $totalPiutangCents,
        ];
    }
}
