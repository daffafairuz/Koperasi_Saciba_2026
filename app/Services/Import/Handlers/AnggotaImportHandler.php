<?php

namespace App\Services\Import\Handlers;

use App\Models\PengaturanKoperasi;
use App\Models\RiwayatStatusAnggota;
use App\Models\SimpananAnggota;
use App\Models\TagihanSimpananWajib;
use App\Models\User;
use App\Services\Import\SpreadsheetReaderService;
use App\Services\KasKoperasiService;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AnggotaImportHandler
{
    /** @var array<string, string> */
    public const array COLUMNS = [
        'nomor_anggota' => 'A',
        'nama_lengkap' => 'B',
        'no_hp' => 'C',
        'peran' => 'D',
        'status' => 'E',
        'wajib_simpanan' => 'F',
        'tanggal_gabung' => 'G',
        'tanggal_keluar' => 'H',
        'nominal_simpanan_pokok' => 'I',
        'status_simpanan_pokok' => 'J',
        'saldo_sw_awal' => 'K',
    ];

    /** @var array<string, list<string>> */
    public const array HEADER_ALIASES = [
        'nomor_anggota' => ['nomor_anggota', 'no_anggota', 'id_anggota'],
        'nama_lengkap' => ['nama_lengkap', 'nama', 'nama_anggota'],
        'no_hp' => ['no_hp', 'nomor_hp', 'hp', 'telepon', 'whatsapp'],
        'peran' => ['peran', 'role'],
        'status' => ['status', 'status_anggota'],
        'wajib_simpanan' => ['wajib_simpanan', 'wajib_sw'],
        'tanggal_gabung' => ['tanggal_gabung', 'tgl_gabung'],
        'tanggal_keluar' => ['tanggal_keluar', 'tgl_keluar'],
        'nominal_simpanan_pokok' => ['nominal_simpanan_pokok', 'sp', 'simpanan_pokok'],
        'status_simpanan_pokok' => ['status_simpanan_pokok', 'status_sp'],
        'saldo_sw_awal' => ['saldo_sw_awal', 'saldo_awal_sw', 'sw_awal', 'saldo_sw'],
    ];

    public function __construct(
        private readonly SpreadsheetReaderService $reader,
        private readonly KasKoperasiService $kasKoperasiService,
    ) {}

    /**
     * @param  array{mode_import?: string, periode_tutup_buku?: string, tanggal_cut_off?: string}  $options
     * @return array{rows: list<array<string, mixed>>, summary: array<string, mixed>, errors: list<array{row: int, field: string, message: string}>}
     */
    public function preview(Worksheet $sheet, array $options = []): array
    {
        $modeImport = strtoupper((string) ($options['mode_import'] ?? 'MIGRASI'));
        $tanggalDefault = isset($options['tanggal_cut_off']) && $options['tanggal_cut_off'] !== ''
            ? Carbon::parse((string) $options['tanggal_cut_off'])
            : now();
        $defaultStatusSp = $modeImport === 'TAMBAH_BARU'
            ? SimpananAnggota::STATUS_POKOK_BELUM_BAYAR
            : SimpananAnggota::STATUS_POKOK_LUNAS;

        $pengaturan = PengaturanKoperasi::query()->latest('diperbarui_pada')->latest('created_at')->first();
        $defaultSpCents = $this->kasKoperasiService->toCents((string) ($pengaturan?->nominal_simpanan_pokok ?? '100000.00'));

        $existingByNomor = User::query()->get()->keyBy('nomor_anggota');
        $existingByHp = User::query()->pluck('nomor_anggota', 'no_hp')->all();
        $activeAdminCount = User::countActiveAdmins();

        $rawRows = $this->reader->extractRows($sheet, self::COLUMNS, self::HEADER_ALIASES);

        $rows = [];
        $errors = [];
        $seenNomor = [];
        $seenHp = [];
        $countCreate = 0;
        $countUpdate = 0;
        $countWarning = 0;
        $countError = 0;
        $totalSwAwalCents = 0;
        $placeholders = [];

        foreach ($rawRows as $entry) {
            $rowNum = $entry['row'];
            $d = $entry['data'];
            $rowErrors = [];
            $rowWarnings = [];

            $nomorAnggota = $this->reader->cleanString($d['nomor_anggota'] ?? null);
            $namaLengkap = $this->reader->cleanString($d['nama_lengkap'] ?? null);

            if ($nomorAnggota === '') {
                $rowErrors[] = 'Kolom nomor_anggota wajib diisi.';
            } elseif (mb_strlen($nomorAnggota) > 20) {
                $rowErrors[] = 'nomor_anggota maksimal 20 karakter.';
            } elseif (isset($seenNomor[$nomorAnggota])) {
                $rowErrors[] = "nomor_anggota '{$nomorAnggota}' duplikat dengan baris {$seenNomor[$nomorAnggota]}.";
            } else {
                $seenNomor[$nomorAnggota] = $rowNum;
            }

            if ($namaLengkap === '' || mb_strlen($namaLengkap) < 2) {
                $rowErrors[] = 'Kolom nama_lengkap wajib diisi (minimal 2 karakter).';
            }

            $existingUser = $nomorAnggota !== '' ? $existingByNomor->get($nomorAnggota) : null;
            $rawNoHp = $this->reader->cleanString($d['no_hp'] ?? null);
            $noHpNormalized = $this->reader->normalizePhoneNumber($rawNoHp);
            $pakaiPlaceholder = false;

            if ($noHpNormalized === '') {
                if ($existingUser !== null) {
                    $noHpNormalized = $existingUser->no_hp;
                    $pakaiPlaceholder = str_starts_with($noHpNormalized, '08000');
                } else {
                    $pakaiPlaceholder = true;
                    $rowWarnings[] = 'No. HP kosong — akan dibuatkan nomor placeholder 08000...';
                }
            } else {
                $hpOwnerInDb = $existingByHp[$noHpNormalized] ?? null;
                $hpOwnerChanged = $hpOwnerInDb !== null && ($existingUser === null || $hpOwnerInDb !== $existingUser->nomor_anggota);
                if ($hpOwnerChanged || isset($seenHp[$noHpNormalized])) {
                    $pakaiPlaceholder = true;
                    $rowWarnings[] = "No. HP '{$noHpNormalized}' bentrok — akan diganti placeholder 08000...";
                } else {
                    $seenHp[$noHpNormalized] = $rowNum;
                }
            }

            $peranRaw = strtoupper($this->reader->cleanString($d['peran'] ?? null));
            $peran = $peranRaw !== '' ? $peranRaw : ($existingUser?->peran ?? User::PERAN_ANGGOTA);
            if (! in_array($peran, [User::PERAN_ADMIN, User::PERAN_ANGGOTA], true)) {
                $rowErrors[] = "Nilai peran '{$peranRaw}' tidak valid (gunakan ANGGOTA atau ADMIN).";
                $peran = User::PERAN_ANGGOTA;
            }

            $statusRaw = strtoupper($this->reader->cleanString($d['status'] ?? null));
            $status = $statusRaw !== '' ? $statusRaw : ($existingUser?->status ?? User::STATUS_AKTIF);
            if (! in_array($status, [User::STATUS_AKTIF, User::STATUS_KELUAR], true)) {
                $rowErrors[] = "Nilai status '{$statusRaw}' tidak valid (gunakan AKTIF atau KELUAR).";
                $status = User::STATUS_AKTIF;
            }

            if (
                $existingUser !== null
                && $existingUser->isAdmin()
                && $existingUser->isAktif()
                && $activeAdminCount <= 1
                && ($peran !== User::PERAN_ADMIN || $status !== User::STATUS_AKTIF)
            ) {
                $rowErrors[] = 'Last-Admin Guard: tidak dapat menurunkan peran atau menonaktifkan satu-satunya Admin aktif.';
            }

            $wajibSimpanan = $this->reader->parseBooleanValue(
                $d['wajib_simpanan'] ?? null,
                $existingUser?->wajib_simpanan ?? true,
            );

            $tanggalGabung = $this->reader->parseDateValue($d['tanggal_gabung'] ?? null)
                ?? ($existingUser?->tanggal_gabung?->copy() ?? $tanggalDefault->copy());
            $tanggalKeluar = $status === User::STATUS_KELUAR
                ? ($this->reader->parseDateValue($d['tanggal_keluar'] ?? null) ?? $existingUser?->tanggal_keluar?->copy() ?? $tanggalDefault->copy())
                : null;

            $spValue = $this->reader->parseNumericValue($d['nominal_simpanan_pokok'] ?? null);
            $nominalSpCents = $spValue > 0 ? $this->kasKoperasiService->toCents($spValue) : $defaultSpCents;

            $statusSpRaw = strtoupper($this->reader->cleanString($d['status_simpanan_pokok'] ?? null));
            $statusSp = $statusSpRaw !== '' ? $statusSpRaw : $defaultStatusSp;
            if (! in_array($statusSp, [SimpananAnggota::STATUS_POKOK_LUNAS, SimpananAnggota::STATUS_POKOK_BELUM_BAYAR], true)) {
                $rowErrors[] = "Nilai status_simpanan_pokok '{$statusSpRaw}' tidak valid (gunakan LUNAS atau BELUM_BAYAR).";
                $statusSp = $defaultStatusSp;
            }

            $saldoSwValue = $this->reader->parseNumericValue($d['saldo_sw_awal'] ?? null);
            if ($saldoSwValue < 0) {
                $rowErrors[] = 'saldo_sw_awal tidak boleh bernilai negatif.';
            }
            $saldoSwAwalCents = max(0, $this->kasKoperasiService->toCents($saldoSwValue));

            $action = $rowErrors !== [] ? 'ERROR' : ($existingUser !== null ? 'UPDATE' : 'CREATE');

            if ($action === 'ERROR') {
                $countError++;
                foreach ($rowErrors as $msg) {
                    $errors[] = ['row' => $rowNum, 'field' => 'anggota', 'message' => $msg];
                }
            } elseif ($action === 'CREATE') {
                $countCreate++;
                $totalSwAwalCents += $saldoSwAwalCents;
            } else {
                $countUpdate++;
                $totalSwAwalCents += $saldoSwAwalCents;
            }

            if ($rowWarnings !== [] && $action !== 'ERROR') {
                $countWarning++;
            }

            if ($pakaiPlaceholder && $action !== 'ERROR') {
                $placeholders[] = $nomorAnggota;
            }

            $rows[] = [
                'row' => $rowNum,
                'action' => $action,
                'errors' => $rowErrors,
                'warnings' => $rowWarnings,
                'normalized' => [
                    'nomor_anggota' => $nomorAnggota,
                    'nama_lengkap' => $namaLengkap,
                    'no_hp' => $pakaiPlaceholder ? '' : $noHpNormalized,
                    'pakai_placeholder' => $pakaiPlaceholder,
                    'peran' => $peran,
                    'status' => $status,
                    'wajib_simpanan' => $wajibSimpanan,
                    'tanggal_gabung' => $tanggalGabung->toDateString(),
                    'tanggal_keluar' => $tanggalKeluar?->toDateString(),
                    'nominal_simpanan_pokok_cents' => $nominalSpCents,
                    'status_simpanan_pokok' => $statusSp,
                    'saldo_sw_awal_cents' => $saldoSwAwalCents,
                ],
                'display' => [
                    'Kolom A' => $nomorAnggota,
                    'Nama' => $namaLengkap,
                    'No. HP' => $pakaiPlaceholder ? 'Placeholder' : $noHpNormalized,
                    'Status / Peran' => "{$status} / {$peran}",
                    'SP' => format_rupiah($nominalSpCents / 100)." ({$statusSp})",
                    'Saldo SW Awal' => format_rupiah($saldoSwAwalCents / 100),
                ],
            ];
        }

        return [
            'rows' => $rows,
            'errors' => $errors,
            'summary' => [
                'total_baris' => count($rows),
                'akan_dibuat' => $countCreate,
                'akan_diperbarui' => $countUpdate,
                'akan_dilewati' => 0,
                'warning' => $countWarning,
                'error' => $countError,
                'total_sw_awal_cents' => $totalSwAwalCents,
                'total_sw_awal_label' => format_rupiah($totalSwAwalCents / 100),
                'jumlah_placeholder' => count($placeholders),
            ],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  array{mode_import?: string, periode_tutup_buku?: string}  $options
     * @return array{dibuat: int, diperbarui: int, dilewati: int, total_sw_awal_cents: int, placeholders: list<array{nomor_anggota: string, nama_lengkap: string, no_hp_placeholder: string}>}
     */
    public function commit(array $rows, User $admin, string $passwordAwalHash, array $options = []): array
    {
        $modeImport = strtoupper((string) ($options['mode_import'] ?? 'MIGRASI'));
        $periodeTutupBuku = trim((string) ($options['periode_tutup_buku'] ?? ''));

        $dibuat = 0;
        $diperbarui = 0;
        $dilewati = 0;
        $totalSwAwalCents = 0;
        $placeholders = [];
        $placeholderCounter = 1;

        foreach ($rows as $entry) {
            if (($entry['action'] ?? '') === 'ERROR') {
                $dilewati++;

                continue;
            }

            $n = $entry['normalized'];
            $existingUser = User::query()->where('nomor_anggota', $n['nomor_anggota'])->first();

            $noHpFinal = $n['no_hp'];
            $pakaiPlaceholder = (bool) $n['pakai_placeholder'];

            if ($noHpFinal === '') {
                if ($existingUser !== null) {
                    $noHpFinal = $existingUser->no_hp;
                    $pakaiPlaceholder = str_starts_with($noHpFinal, '08000');
                } else {
                    $noHpFinal = $this->generateUniquePlaceholderHp($n['nomor_anggota'], $placeholderCounter);
                    $pakaiPlaceholder = true;
                }
            } else {
                $hpDipakaiLain = User::query()
                    ->where('no_hp', $noHpFinal)
                    ->when($existingUser !== null, fn ($q) => $q->where('id', '!=', $existingUser->id))
                    ->exists();

                if ($hpDipakaiLain) {
                    $noHpFinal = $this->generateUniquePlaceholderHp($n['nomor_anggota'], $placeholderCounter);
                    $pakaiPlaceholder = true;
                }
            }

            if ($existingUser === null) {
                $anggota = User::query()->create([
                    'nomor_anggota' => $n['nomor_anggota'],
                    'nama_lengkap' => $n['nama_lengkap'],
                    'no_hp' => $noHpFinal,
                    'password' => $passwordAwalHash,
                    'peran' => $n['peran'],
                    'status' => $n['status'],
                    'wajib_simpanan' => $n['wajib_simpanan'],
                    'tanggal_gabung' => $n['tanggal_gabung'],
                    'tanggal_keluar' => $n['tanggal_keluar'],
                ]);
                $dibuat++;
            } else {
                $existingUser->update([
                    'nama_lengkap' => $n['nama_lengkap'],
                    'no_hp' => $noHpFinal,
                    'peran' => $n['peran'],
                    'status' => $n['status'],
                    'wajib_simpanan' => $n['wajib_simpanan'],
                    'tanggal_gabung' => $n['tanggal_gabung'],
                    'tanggal_keluar' => $n['tanggal_keluar'],
                ]);
                $anggota = $existingUser;
                $diperbarui++;
            }

            if ($pakaiPlaceholder) {
                $placeholders[] = [
                    'nomor_anggota' => $anggota->nomor_anggota,
                    'nama_lengkap' => $anggota->nama_lengkap,
                    'no_hp_placeholder' => $anggota->no_hp,
                ];
            }

            if ($n['status'] === User::STATUS_KELUAR) {
                $tanggalKeluar = Carbon::parse($n['tanggal_keluar'] ?? $n['tanggal_gabung']);
                RiwayatStatusAnggota::query()->firstOrCreate(
                    [
                        'anggota_id' => $anggota->id,
                        'status_sebelumnya' => RiwayatStatusAnggota::STATUS_AKTIF,
                        'status_baru' => RiwayatStatusAnggota::STATUS_KELUAR,
                    ],
                    [
                        'alasan' => 'Status KELUAR hasil import Excel/CSV.',
                        'tanggal_pengajuan' => $tanggalKeluar->copy()->setTime(9, 0, 0),
                        'disetujui_oleh' => $admin->id,
                        'tanggal_disetujui' => $tanggalKeluar->copy()->setTime(14, 0, 0),
                    ],
                );
            }

            $terbayarSwWebCents = TagihanSimpananWajib::query()
                ->where('anggota_id', $anggota->id)
                ->get()
                ->sum(fn (TagihanSimpananWajib $t): int => $this->kasKoperasiService->toCents((string) $t->nominal_terbayar));

            $simpananLama = SimpananAnggota::query()->where('anggota_id', $anggota->id)->first();
            $periodeTerakhir = $simpananLama?->periode_sw_terakhir;

            if (
                $modeImport === 'MIGRASI'
                && preg_match('/^(\d{4})(0[1-9]|1[0-2])$/', $periodeTutupBuku) === 1
                && ($periodeTerakhir === null || $periodeTutupBuku > $periodeTerakhir)
            ) {
                $periodeTerakhir = $periodeTutupBuku;
            }

            SimpananAnggota::query()->updateOrCreate(
                ['anggota_id' => $anggota->id],
                [
                    'nominal_simpanan_pokok' => $this->kasKoperasiService->formatCents($n['nominal_simpanan_pokok_cents']),
                    'status_simpanan_pokok' => $n['status_simpanan_pokok'],
                    'tanggal_lunas_pokok' => $n['status_simpanan_pokok'] === SimpananAnggota::STATUS_POKOK_LUNAS
                        ? ($simpananLama?->tanggal_lunas_pokok ?? Carbon::parse($n['tanggal_gabung'])->setTime(10, 0, 0))
                        : null,
                    'saldo_sw_awal' => $this->kasKoperasiService->formatCents($n['saldo_sw_awal_cents']),
                    'total_simpanan_wajib' => $this->kasKoperasiService->formatCents($n['saldo_sw_awal_cents'] + $terbayarSwWebCents),
                    'periode_sw_terakhir' => $periodeTerakhir,
                ],
            );

            $totalSwAwalCents += $n['saldo_sw_awal_cents'];
        }

        return [
            'dibuat' => $dibuat,
            'diperbarui' => $diperbarui,
            'dilewati' => $dilewati,
            'total_sw_awal_cents' => $totalSwAwalCents,
            'placeholders' => $placeholders,
        ];
    }

    private function generateUniquePlaceholderHp(string $nomorAnggota, int &$counter): string
    {
        $angkaNomor = preg_replace('/\D+/', '', $nomorAnggota) ?? '';

        if ($angkaNomor !== '') {
            $kandidat = '08000'.str_pad(substr($angkaNomor, -7), 7, '0', STR_PAD_LEFT);
            if (! User::query()->where('no_hp', $kandidat)->exists()) {
                return $kandidat;
            }
        }

        do {
            $kandidat = '080009'.str_pad((string) $counter, 6, '0', STR_PAD_LEFT);
            $counter++;
        } while (User::query()->where('no_hp', $kandidat)->exists());

        return $kandidat;
    }
}
