<?php

namespace App\Services\Import\Handlers;

use App\Models\PengaturanKoperasi;
use App\Models\TransaksiKasUsaha;
use App\Models\User;
use App\Services\Import\SpreadsheetReaderService;
use App\Services\KasKoperasiService;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class KasUsahaImportHandler
{
    /** @var array<string, string> */
    public const array COLUMNS = [
        'tanggal_transaksi' => 'A',
        'jenis_arus' => 'B',
        'kategori' => 'C',
        'nominal' => 'D',
        'keterangan' => 'E',
        'kode_referensi' => 'F',
    ];

    /** @var array<string, list<string>> */
    public const array HEADER_ALIASES = [
        'tanggal_transaksi' => ['tanggal_transaksi', 'tanggal', 'tgl'],
        'jenis_arus' => ['jenis_arus', 'arus_kas', 'arus', 'jenis'],
        'kategori' => ['kategori', 'pos'],
        'nominal' => ['nominal', 'jumlah', 'nilai'],
        'keterangan' => ['keterangan', 'uraian', 'deskripsi', 'catatan'],
        'kode_referensi' => ['kode_referensi', 'nomor_transaksi', 'no_transaksi', 'referensi'],
    ];

    public function __construct(
        private readonly SpreadsheetReaderService $reader,
        private readonly KasKoperasiService $kasKoperasiService,
    ) {}

    /**
     * @return array{rows: list<array<string, mixed>>, summary: array<string, mixed>, errors: list<array{row: int, field: string, message: string}>}
     */
    public function preview(Worksheet $sheet): array
    {
        $rawRows = $this->reader->extractRows($sheet, self::COLUMNS, self::HEADER_ALIASES);
        $existingNomor = TransaksiKasUsaha::query()->pluck('id', 'nomor_transaksi')->all();
        $saldoAwalCents = $this->kasKoperasiService->ringkasanKas()['total_kas_koperasi_cents'];

        $rows = [];
        $errors = [];
        $seenRefs = [];
        $countCreate = 0;
        $countSkip = 0;
        $countError = 0;
        $totalMasukCents = 0;
        $totalKeluarCents = 0;

        foreach ($rawRows as $entry) {
            $rowNum = $entry['row'];
            $d = $entry['data'];
            $rowErrors = [];
            $rowWarnings = [];

            $tanggal = $this->reader->parseDateValue($d['tanggal_transaksi'] ?? null);
            if ($tanggal === null) {
                $rowErrors[] = 'Format tanggal_transaksi tidak valid (gunakan YYYY-MM-DD atau DD/MM/YYYY).';
            }

            $arusRaw = strtoupper($this->reader->cleanString($d['jenis_arus'] ?? null));
            if (! in_array($arusRaw, [TransaksiKasUsaha::ARUS_MASUK, TransaksiKasUsaha::ARUS_KELUAR], true)) {
                $rowErrors[] = "jenis_arus '{$arusRaw}' tidak valid (gunakan MASUK atau KELUAR).";
            }

            $kategori = strtoupper($this->reader->cleanString($d['kategori'] ?? null));
            if ($kategori === '' || mb_strlen($kategori) > 100) {
                $rowErrors[] = 'kategori wajib diisi (maksimal 100 karakter).';
            }

            $nominalCents = $this->kasKoperasiService->toCents($this->reader->parseNumericValue($d['nominal'] ?? null));
            if ($nominalCents < 100000) {
                $rowErrors[] = 'nominal minimal Rp 1.000.';
            }

            $keterangan = $this->reader->cleanString($d['keterangan'] ?? null);
            if ($keterangan === '' || mb_strlen($keterangan) > 500) {
                $rowErrors[] = 'keterangan wajib diisi (maksimal 500 karakter).';
            }

            $kodeRef = $this->reader->cleanString($d['kode_referensi'] ?? null);
            $alreadyExists = false;
            if ($kodeRef !== '') {
                if (mb_strlen($kodeRef) > 30) {
                    $rowErrors[] = 'kode_referensi maksimal 30 karakter.';
                } elseif (isset($seenRefs[$kodeRef])) {
                    $rowErrors[] = "kode_referensi '{$kodeRef}' duplikat dengan baris {$seenRefs[$kodeRef]}.";
                } else {
                    $seenRefs[$kodeRef] = $rowNum;
                    $alreadyExists = isset($existingNomor[$kodeRef]);
                }
            }

            $action = $rowErrors !== [] ? 'ERROR' : ($alreadyExists ? 'SKIP' : 'CREATE');

            if ($action === 'ERROR') {
                $countError++;
                foreach ($rowErrors as $msg) {
                    $errors[] = ['row' => $rowNum, 'field' => 'kas_usaha', 'message' => $msg];
                }
            } elseif ($action === 'SKIP') {
                $countSkip++;
                $rowWarnings[] = "Referensi '{$kodeRef}' sudah ada (dilewati / idempoten).";
            } else {
                $countCreate++;
                if ($arusRaw === TransaksiKasUsaha::ARUS_MASUK) {
                    $totalMasukCents += $nominalCents;
                } else {
                    $totalKeluarCents += $nominalCents;
                }
            }

            $rows[] = [
                'row' => $rowNum,
                'action' => $action,
                'errors' => $rowErrors,
                'warnings' => $rowWarnings,
                'normalized' => [
                    'tanggal_transaksi' => $tanggal?->toDateString(),
                    'jenis_arus' => $arusRaw,
                    'kategori' => $kategori,
                    'nominal_cents' => $nominalCents,
                    'keterangan' => $keterangan,
                    'kode_referensi' => $kodeRef !== '' ? $kodeRef : null,
                ],
                'display' => [
                    'Tanggal' => $tanggal?->toDateString() ?? '-',
                    'Arus' => $arusRaw,
                    'Kategori' => $kategori,
                    'Nominal' => format_rupiah($nominalCents / 100),
                    'Keterangan' => $keterangan,
                    'Referensi' => $kodeRef !== '' ? $kodeRef : '(Otomatis)',
                ],
            ];
        }

        $saldoAkhirCents = $saldoAwalCents + $totalMasukCents - $totalKeluarCents;
        if ($saldoAkhirCents < 0) {
            $errors[] = [
                'row' => 0,
                'field' => 'saldo',
                'message' => 'Total pengeluaran melebihi saldo kas koperasi (saldo proyeksi menjadi '.format_rupiah($saldoAkhirCents / 100).').',
            ];
            $countError++;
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
                'total_masuk_cents' => $totalMasukCents,
                'total_masuk_label' => format_rupiah($totalMasukCents / 100),
                'total_keluar_cents' => $totalKeluarCents,
                'total_keluar_label' => format_rupiah($totalKeluarCents / 100),
                'saldo_akhir_label' => format_rupiah($saldoAkhirCents / 100),
            ],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array{dibuat: int, dilewati: int, total_masuk_cents: int, total_keluar_cents: int}
     */
    public function commit(array $rows, User $admin): array
    {
        PengaturanKoperasi::query()->latest('diperbarui_pada')->latest('created_at')->lockForUpdate()->first();

        $saldoAwalCents = $this->kasKoperasiService->ringkasanKas()['total_kas_koperasi_cents'];
        $dibuat = 0;
        $dilewati = 0;
        $totalMasukCents = 0;
        $totalKeluarCents = 0;

        foreach ($rows as $entry) {
            if (in_array($entry['action'] ?? '', ['ERROR', 'SKIP'], true)) {
                $dilewati++;

                continue;
            }

            $n = $entry['normalized'];
            $nomorTransaksi = $n['kode_referensi']
                ?? $this->generateNomorTransaksi(Carbon::parse($n['tanggal_transaksi']));

            if (TransaksiKasUsaha::query()->where('nomor_transaksi', $nomorTransaksi)->exists()) {
                $dilewati++;

                continue;
            }

            TransaksiKasUsaha::query()->create([
                'nomor_transaksi' => $nomorTransaksi,
                'tanggal_transaksi' => $n['tanggal_transaksi'],
                'jenis_arus' => $n['jenis_arus'],
                'kategori' => $n['kategori'],
                'keterangan' => $n['keterangan'],
                'nominal' => $this->kasKoperasiService->formatCents($n['nominal_cents']),
                'diinput_oleh' => $admin->id,
            ]);

            if ($n['jenis_arus'] === TransaksiKasUsaha::ARUS_MASUK) {
                $totalMasukCents += $n['nominal_cents'];
            } else {
                $totalKeluarCents += $n['nominal_cents'];
            }

            $dibuat++;
        }

        if (($saldoAwalCents + $totalMasukCents - $totalKeluarCents) < 0) {
            throw ValidationException::withMessages([
                'file' => 'Saldo kas koperasi tidak mencukupi untuk memproses seluruh transaksi KELUAR pada file ini.',
            ]);
        }

        return [
            'dibuat' => $dibuat,
            'dilewati' => $dilewati,
            'total_masuk_cents' => $totalMasukCents,
            'total_keluar_cents' => $totalKeluarCents,
        ];
    }

    private function generateNomorTransaksi(Carbon $tanggal): string
    {
        $prefix = 'KAS-'.$tanggal->format('Ymd').'-';

        $nomorTerakhir = TransaksiKasUsaha::query()
            ->where('nomor_transaksi', 'like', $prefix.'%')
            ->orderByDesc('nomor_transaksi')
            ->lockForUpdate()
            ->value('nomor_transaksi');

        $urutanBerikutnya = 1;
        if (is_string($nomorTerakhir)) {
            $urutanBerikutnya = ((int) substr($nomorTerakhir, strlen($prefix))) + 1;
        }

        return $prefix.str_pad((string) $urutanBerikutnya, 4, '0', STR_PAD_LEFT);
    }
}
