<?php

namespace App\Services\Import;

use App\Models\ImportLog;
use App\Models\TransaksiKasUsaha;
use App\Models\User;
use App\Services\Import\Handlers\AnggotaImportHandler;
use App\Services\Import\Handlers\KasUsahaImportHandler;
use App\Services\Import\Handlers\PembayaranImportHandler;
use App\Services\Import\Handlers\PiutangImportHandler;
use App\Services\KasKoperasiService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ExcelImportService
{
    public const int MAX_ROWS = 5000;

    public const int PREVIEW_TTL_MINUTES = 60;

    /** @var list<string> */
    public const array SHEET_ANGGOTA_CANDIDATES = ['Anggota_sw', 'Data_Koperasi'];

    /** @var list<string> */
    public const array SHEET_PIUTANG_CANDIDATES = ['Piutang'];

    /** @var list<string> */
    public const array SHEET_KAS_CANDIDATES = ['Neraca 2025', 'Dashboard'];

    public const string NOMOR_TRANSAKSI_SALDO_AWAL = 'KAS-MIG-SALDO-AWAL';

    public function __construct(
        private readonly SpreadsheetReaderService $reader,
        private readonly KasKoperasiService $kasKoperasiService,
        private readonly AnggotaImportHandler $anggotaHandler,
        private readonly PiutangImportHandler $piutangHandler,
        private readonly KasUsahaImportHandler $kasUsahaHandler,
        private readonly PembayaranImportHandler $pembayaranHandler,
    ) {}

    /**
     * @param  array{mode_import?: string, periode_tutup_buku?: string, tanggal_cut_off?: string, password_awal?: string}  $options
     * @return array<string, mixed>
     */
    public function preview(
        string $storagePath,
        string $originalName,
        string $extension,
        int $sizeBytes,
        string $jenisImport,
        array $options,
        User $admin,
    ): array {
        $fullPath = Storage::disk('local')->path($storagePath);
        $spreadsheet = $this->reader->loadSpreadsheet($fullPath, $extension);

        $previewData = match ($jenisImport) {
            ImportLog::JENIS_ANGGOTA_SW => $this->previewSingle('anggota_sw', $this->anggotaHandler->preview($spreadsheet->getActiveSheet(), $options)),
            ImportLog::JENIS_PIUTANG => $this->previewSingle('piutang', $this->piutangHandler->preview($spreadsheet->getActiveSheet(), $options)),
            ImportLog::JENIS_KAS_USAHA => $this->previewSingle('kas_usaha', $this->kasUsahaHandler->preview($spreadsheet->getActiveSheet())),
            ImportLog::JENIS_PEMBAYARAN => $this->previewSingle('pembayaran', $this->pembayaranHandler->preview($spreadsheet->getActiveSheet())),
            ImportLog::JENIS_WORKBOOK => $this->previewWorkbook($spreadsheet, $options),
            default => throw ValidationException::withMessages(['jenis_import' => 'Jenis import tidak valid.']),
        };

        $totalBaris = (int) ($previewData['summary']['total_baris'] ?? 0);
        if ($totalBaris === 0) {
            Storage::disk('local')->delete($storagePath);
            throw ValidationException::withMessages([
                'file' => 'File tidak berisi baris data yang dapat diproses (pastikan baris header berada di baris 1 dan data dimulai dari baris 2).',
            ]);
        }

        if ($totalBaris > self::MAX_ROWS) {
            Storage::disk('local')->delete($storagePath);
            throw ValidationException::withMessages([
                'file' => 'Jumlah baris melebihi batas maksimum '.number_format(self::MAX_ROWS, 0, ',', '.').' baris per sekali import.',
            ]);
        }

        $token = (string) Str::uuid();
        $payload = [
            'token' => $token,
            'storage_path' => $storagePath,
            'nama_file_asli' => $originalName,
            'format_file' => strtolower($extension),
            'ukuran_bytes' => $sizeBytes,
            'jenis_import' => $jenisImport,
            'mode_import' => strtoupper((string) ($options['mode_import'] ?? 'MIGRASI')),
            'options' => $options,
            'user_id' => $admin->id,
            'sections' => $previewData['sections'],
            'errors' => $previewData['errors'],
            'summary' => $previewData['summary'],
            'created_at' => now()->toIso8601String(),
        ];

        Cache::put($this->cacheKey($token), $payload, now()->addMinutes(self::PREVIEW_TTL_MINUTES));
        $spreadsheet->disconnectWorksheets();

        return $payload;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getPreview(string $token, User $admin): ?array
    {
        $payload = Cache::get($this->cacheKey($token));
        if (! is_array($payload) || ($payload['user_id'] ?? null) !== $admin->id) {
            return null;
        }

        return $payload;
    }

    public function commit(string $token, User $admin): ImportLog
    {
        $payload = Cache::get($this->cacheKey($token));
        if (! is_array($payload) || ($payload['user_id'] ?? null) !== $admin->id) {
            throw ValidationException::withMessages([
                'token' => 'Sesi preview import sudah kedaluwarsa atau sudah diproses. Silakan unggah ulang file Anda.',
            ]);
        }

        if ((int) ($payload['summary']['error'] ?? 0) > 0) {
            throw ValidationException::withMessages([
                'token' => 'Import dibatalkan (Strict Mode) karena masih terdapat baris ERROR. Perbaiki file lalu unggah ulang.',
            ]);
        }

        $consumed = Cache::pull($this->cacheKey($token));
        if (! is_array($consumed)) {
            throw ValidationException::withMessages([
                'token' => 'Batch import ini sedang atau sudah diproses.',
            ]);
        }

        $options = $consumed['options'] ?? [];
        $passwordAwal = trim((string) ($options['password_awal'] ?? ''));
        $passwordAwalHash = Hash::make($passwordAwal !== '' ? $passwordAwal : 'password');

        try {
            return DB::transaction(function () use ($consumed, $admin, $options, $passwordAwalHash): ImportLog {
                $dibuat = 0;
                $diperbarui = 0;
                $dilewati = 0;
                $ringkasan = [];
                $sections = $consumed['sections'] ?? [];

                if (isset($sections['anggota_sw'])) {
                    $hasil = $this->anggotaHandler->commit($sections['anggota_sw']['rows'], $admin, $passwordAwalHash, $options);
                    $dibuat += $hasil['dibuat'];
                    $diperbarui += $hasil['diperbarui'];
                    $dilewati += $hasil['dilewati'];
                    $ringkasan['anggota_sw'] = [
                        'dibuat' => $hasil['dibuat'],
                        'diperbarui' => $hasil['diperbarui'],
                        'total_sw_awal' => format_rupiah($hasil['total_sw_awal_cents'] / 100),
                        'placeholders' => $hasil['placeholders'],
                    ];
                }

                if (isset($sections['piutang'])) {
                    $hasil = $this->piutangHandler->commit($sections['piutang']['rows'], $admin, $options);
                    $dibuat += $hasil['dibuat'];
                    $dilewati += $hasil['dilewati'];
                    $ringkasan['piutang'] = [
                        'dibuat' => $hasil['dibuat'],
                        'dilewati' => $hasil['dilewati'],
                        'cicilan_baru' => $hasil['cicilan_baru'],
                        'total_piutang' => format_rupiah($hasil['total_piutang_cents'] / 100),
                    ];
                }

                if (isset($sections['kas_usaha'])) {
                    $hasil = $this->kasUsahaHandler->commit($sections['kas_usaha']['rows'], $admin);
                    $dibuat += $hasil['dibuat'];
                    $dilewati += $hasil['dilewati'];
                    $ringkasan['kas_usaha'] = [
                        'dibuat' => $hasil['dibuat'],
                        'dilewati' => $hasil['dilewati'],
                        'total_masuk' => format_rupiah($hasil['total_masuk_cents'] / 100),
                        'total_keluar' => format_rupiah($hasil['total_keluar_cents'] / 100),
                    ];
                }

                if (isset($sections['pembayaran'])) {
                    $hasil = $this->pembayaranHandler->commit($sections['pembayaran']['rows'], $admin);
                    $dibuat += $hasil['dibuat'];
                    $dilewati += $hasil['dilewati'];
                    $ringkasan['pembayaran'] = [
                        'item_diproses' => $hasil['dibuat'],
                        'jumlah_struk' => $hasil['jumlah_struk'],
                        'total_nominal' => format_rupiah($hasil['total_nominal_cents'] / 100),
                    ];
                }

                if (isset($sections['saldo_kas_awal']) && ($sections['saldo_kas_awal']['saldo_cents'] ?? 0) > 0) {
                    $saldoCents = (int) $sections['saldo_kas_awal']['saldo_cents'];
                    $tanggalSaldo = isset($options['tanggal_cut_off']) && $options['tanggal_cut_off'] !== ''
                        ? Carbon::parse((string) $options['tanggal_cut_off'])
                        : now();
                    $sheetTitle = (string) ($sections['saldo_kas_awal']['sheet_title'] ?? 'Neraca');

                    TransaksiKasUsaha::query()->updateOrCreate(
                        ['nomor_transaksi' => self::NOMOR_TRANSAKSI_SALDO_AWAL],
                        [
                            'tanggal_transaksi' => $tanggalSaldo->toDateString(),
                            'jenis_arus' => TransaksiKasUsaha::ARUS_MASUK,
                            'kategori' => 'SALDO_AWAL',
                            'keterangan' => "Saldo awal kas koperasi hasil import workbook Excel (sheet {$sheetTitle}).",
                            'nominal' => $this->kasKoperasiService->formatCents($saldoCents),
                            'diinput_oleh' => $admin->id,
                        ],
                    );
                    $dibuat++;
                    $ringkasan['saldo_kas_awal'] = format_rupiah($saldoCents / 100);
                }

                return ImportLog::query()->create([
                    'jenis_import' => $consumed['jenis_import'],
                    'nama_file_asli' => $consumed['nama_file_asli'],
                    'format_file' => $consumed['format_file'],
                    'ukuran_bytes' => $consumed['ukuran_bytes'],
                    'mode_import' => $consumed['mode_import'],
                    'total_baris' => (int) ($consumed['summary']['total_baris'] ?? 0),
                    'baris_dibuat' => $dibuat,
                    'baris_diperbarui' => $diperbarui,
                    'baris_dilewati' => $dilewati,
                    'baris_error' => 0,
                    'status' => ImportLog::STATUS_SELESAI,
                    'ringkasan_json' => $ringkasan,
                    'diimpor_oleh' => $admin->id,
                ]);
            });
        } finally {
            if (! empty($consumed['storage_path'])) {
                Storage::disk('local')->delete((string) $consumed['storage_path']);
            }
        }
    }

    /**
     * @param  array{rows: list<array<string, mixed>>, summary: array<string, mixed>, errors: list<array{row: int, field: string, message: string}>}  $result
     * @return array{sections: array<string, mixed>, errors: list<array{row: int, field: string, message: string}>, summary: array<string, mixed>}
     */
    private function previewSingle(string $key, array $result): array
    {
        return [
            'sections' => [
                $key => [
                    'title' => match ($key) {
                        'anggota_sw' => 'Data Anggota & Saldo SW Awal',
                        'piutang' => 'Piutang / Pinjaman Migrasi',
                        'kas_usaha' => 'Transaksi Kas Usaha',
                        'pembayaran' => 'Setoran Pembayaran Massal',
                        default => $key,
                    },
                    'rows' => $result['rows'],
                    'summary' => $result['summary'],
                ],
            ],
            'errors' => $result['errors'],
            'summary' => $result['summary'],
        ];
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array{sections: array<string, mixed>, errors: list<array{row: int, field: string, message: string}>, summary: array<string, mixed>}
     */
    private function previewWorkbook(Spreadsheet $spreadsheet, array $options): array
    {
        $sheetAnggota = $this->reader->findSheet($spreadsheet, self::SHEET_ANGGOTA_CANDIDATES);
        $sheetPiutang = $this->reader->findSheet($spreadsheet, self::SHEET_PIUTANG_CANDIDATES);
        $sheetKas = $this->reader->findSheet($spreadsheet, self::SHEET_KAS_CANDIDATES);

        if ($sheetAnggota === null && $sheetPiutang === null && $sheetKas === null) {
            throw ValidationException::withMessages([
                'file' => 'Tidak ada tab sheet yang cocok (Anggota_sw / Data_Koperasi / Piutang / Neraca 2025 / Dashboard) pada file Excel.',
            ]);
        }

        $sections = [];
        $allErrors = [];
        $totalBaris = 0;
        $totalBuat = 0;
        $totalUpdate = 0;
        $totalSkip = 0;
        $totalError = 0;
        $knownAnggotaNomors = [];

        if ($sheetAnggota !== null) {
            $resAnggota = $this->anggotaHandler->preview($sheetAnggota, $options);
            $sections['anggota_sw'] = [
                'title' => 'Sheet '.$sheetAnggota->getTitle().' (Anggota & SW Awal)',
                'rows' => $resAnggota['rows'],
                'summary' => $resAnggota['summary'],
            ];
            $allErrors = array_merge($allErrors, $resAnggota['errors']);
            $totalBaris += (int) $resAnggota['summary']['total_baris'];
            $totalBuat += (int) $resAnggota['summary']['akan_dibuat'];
            $totalUpdate += (int) $resAnggota['summary']['akan_diperbarui'];
            $totalError += (int) $resAnggota['summary']['error'];

            foreach ($resAnggota['rows'] as $row) {
                if (($row['action'] ?? '') !== 'ERROR' && ! empty($row['normalized']['nomor_anggota'])) {
                    $knownAnggotaNomors[] = (string) $row['normalized']['nomor_anggota'];
                }
            }
        }

        if ($sheetPiutang !== null) {
            $resPiutang = $this->piutangHandler->preview($sheetPiutang, array_merge($options, ['known_anggota_nomors' => $knownAnggotaNomors]));
            $sections['piutang'] = [
                'title' => 'Sheet '.$sheetPiutang->getTitle().' (Piutang Migrasi)',
                'rows' => $resPiutang['rows'],
                'summary' => $resPiutang['summary'],
            ];
            $allErrors = array_merge($allErrors, $resPiutang['errors']);
            $totalBaris += (int) $resPiutang['summary']['total_baris'];
            $totalBuat += (int) $resPiutang['summary']['akan_dibuat'];
            $totalSkip += (int) $resPiutang['summary']['akan_dilewati'];
            $totalError += (int) $resPiutang['summary']['error'];
        }

        if ($sheetKas !== null) {
            $saldoCents = $this->extractSaldoKasAwal($sheetKas);
            if ($saldoCents > 0) {
                $sections['saldo_kas_awal'] = [
                    'title' => 'Sheet '.$sheetKas->getTitle().' (Saldo Kas Awal)',
                    'sheet_title' => $sheetKas->getTitle(),
                    'saldo_cents' => $saldoCents,
                    'saldo_label' => format_rupiah($saldoCents / 100),
                    'rows' => [],
                ];
                $totalBaris++;
                $totalBuat++;
            }
        }

        return [
            'sections' => $sections,
            'errors' => $allErrors,
            'summary' => [
                'total_baris' => $totalBaris,
                'akan_dibuat' => $totalBuat,
                'akan_diperbarui' => $totalUpdate,
                'akan_dilewati' => $totalSkip,
                'error' => $totalError,
            ],
        ];
    }

    private function extractSaldoKasAwal(Worksheet $sheet): int
    {
        $cellValue = $sheet->getCell('B2')->getValue();
        if (is_string($cellValue) && str_starts_with($cellValue, '=')) {
            $cellValue = $sheet->getCell('B2')->getCalculatedValue();
        }
        $nilaiKas = $this->reader->parseNumericValue($cellValue);

        if ($nilaiKas <= 0) {
            $highestRow = $sheet->getHighestDataRow();
            for ($row = 1; $row <= $highestRow; $row++) {
                $label = strtoupper($this->reader->readStringCell($sheet, 'A', $row));
                if (str_contains($label, 'SALDO KAS') || $label === 'KAS' || str_contains($label, 'KAS KOPERASI')) {
                    $kandidatVal = $sheet->getCell('B'.$row)->getValue();
                    if (is_string($kandidatVal) && str_starts_with($kandidatVal, '=')) {
                        $kandidatVal = $sheet->getCell('B'.$row)->getCalculatedValue();
                    }
                    $kandidat = $this->reader->parseNumericValue($kandidatVal);
                    if ($kandidat > 0) {
                        $nilaiKas = $kandidat;
                        break;
                    }
                }
            }
        }

        return max(0, $this->kasKoperasiService->toCents($nilaiKas));
    }

    private function cacheKey(string $token): string
    {
        return 'saciba_import_preview_'.$token;
    }
}
