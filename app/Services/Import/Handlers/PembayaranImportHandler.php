<?php

namespace App\Services\Import\Handlers;

use App\Models\CicilanPinjaman;
use App\Models\DetailPembayaran;
use App\Models\PembayaranAnggota;
use App\Models\Pinjaman;
use App\Models\SimpananAnggota;
use App\Models\TagihanSimpananWajib;
use App\Models\User;
use App\Services\Import\SpreadsheetReaderService;
use App\Services\KasKoperasiService;
use App\Services\PembayaranService;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PembayaranImportHandler
{
    /** @var array<string, string> */
    public const array COLUMNS = [
        'tanggal_bayar' => 'A',
        'nomor_anggota' => 'B',
        'metode_bayar' => 'C',
        'jenis_pembayaran' => 'D',
        'referensi' => 'E',
        'nominal_bayar' => 'F',
        'catatan' => 'G',
    ];

    /** @var array<string, list<string>> */
    public const array HEADER_ALIASES = [
        'tanggal_bayar' => ['tanggal_bayar', 'tanggal', 'tgl_bayar'],
        'nomor_anggota' => ['nomor_anggota', 'no_anggota'],
        'metode_bayar' => ['metode_bayar', 'metode'],
        'jenis_pembayaran' => ['jenis_pembayaran', 'jenis', 'pos'],
        'referensi' => ['referensi', 'ref', 'periode', 'nomor_pinjaman'],
        'nominal_bayar' => ['nominal_bayar', 'nominal', 'jumlah'],
        'catatan' => ['catatan', 'keterangan'],
    ];

    public function __construct(
        private readonly SpreadsheetReaderService $reader,
        private readonly KasKoperasiService $kasKoperasiService,
        private readonly PembayaranService $pembayaranService,
    ) {}

    /**
     * @return array{rows: list<array<string, mixed>>, summary: array<string, mixed>, errors: list<array{row: int, field: string, message: string}>}
     */
    public function preview(Worksheet $sheet): array
    {
        $rawRows = $this->reader->extractRows($sheet, self::COLUMNS, self::HEADER_ALIASES);
        $anggotaMap = User::query()->with('simpanan')->get()->keyBy('nomor_anggota');

        $rows = [];
        $errors = [];
        $seenGroupItems = [];
        $groups = [];
        $countCreate = 0;
        $countError = 0;
        $totalNominalCents = 0;

        foreach ($rawRows as $entry) {
            $rowNum = $entry['row'];
            $d = $entry['data'];
            $rowErrors = [];
            $rowWarnings = [];

            $tanggal = $this->reader->parseDateValue($d['tanggal_bayar'] ?? null);
            if ($tanggal === null) {
                $rowErrors[] = 'Format tanggal_bayar tidak valid (gunakan YYYY-MM-DD atau DD/MM/YYYY).';
            }

            $nomorAnggota = $this->reader->cleanString($d['nomor_anggota'] ?? null);
            $anggota = $nomorAnggota !== '' ? $anggotaMap->get($nomorAnggota) : null;
            if ($anggota === null) {
                $rowErrors[] = "Anggota '{$nomorAnggota}' tidak ditemukan di database.";
            }

            $metode = strtoupper($this->reader->cleanString($d['metode_bayar'] ?? null));
            if (! in_array($metode, [PembayaranAnggota::METODE_TUNAI, PembayaranAnggota::METODE_TRANSFER], true)) {
                $rowErrors[] = "metode_bayar '{$metode}' tidak valid (gunakan TUNAI atau TRANSFER).";
            }

            $jenis = strtoupper($this->reader->cleanString($d['jenis_pembayaran'] ?? null));
            $validJenis = [
                DetailPembayaran::JENIS_SIMPANAN_POKOK,
                DetailPembayaran::JENIS_SIMPANAN_WAJIB,
                DetailPembayaran::JENIS_CICILAN_PINJAMAN,
            ];
            if (! in_array($jenis, $validJenis, true)) {
                $rowErrors[] = "jenis_pembayaran '{$jenis}' tidak valid.";
            }

            $referensi = $this->reader->cleanString($d['referensi'] ?? null);
            $nominalCents = $this->kasKoperasiService->toCents($this->reader->parseNumericValue($d['nominal_bayar'] ?? null));
            if ($nominalCents <= 0) {
                $rowErrors[] = 'nominal_bayar harus lebih dari Rp 0.';
            }

            $catatan = $this->reader->cleanString($d['catatan'] ?? null);
            $payloadItem = [];
            $groupKey = ($tanggal?->toDateString() ?? '').'|'.$nomorAnggota.'|'.$metode;

            if ($anggota !== null && in_array($jenis, $validJenis, true) && $nominalCents > 0) {
                if ($jenis === DetailPembayaran::JENIS_SIMPANAN_POKOK) {
                    $simpanan = $anggota->simpanan;
                    $dedupKey = $groupKey.'|SP';
                    if ($simpanan === null) {
                        $rowErrors[] = 'Dompet simpanan anggota tidak ditemukan.';
                    } elseif ($simpanan->status_simpanan_pokok === SimpananAnggota::STATUS_POKOK_LUNAS) {
                        $rowErrors[] = 'Simpanan Pokok anggota ini sudah LUNAS.';
                    } elseif ($nominalCents !== $this->kasKoperasiService->toCents((string) $simpanan->nominal_simpanan_pokok)) {
                        $rowErrors[] = 'Simpanan Pokok harus dibayar penuh sebesar '.format_rupiah($simpanan->nominal_simpanan_pokok).'.';
                    } elseif (isset($seenGroupItems[$dedupKey])) {
                        $rowErrors[] = "Duplikasi item Simpanan Pokok dengan baris {$seenGroupItems[$dedupKey]}.";
                    } else {
                        $seenGroupItems[$dedupKey] = $rowNum;
                        $payloadItem = [
                            'jenis_pembayaran' => DetailPembayaran::JENIS_SIMPANAN_POKOK,
                            'simpanan_anggota_id' => $simpanan->id,
                            'nominal_bayar' => $this->kasKoperasiService->formatCents($nominalCents),
                        ];
                    }
                } elseif ($jenis === DetailPembayaran::JENIS_SIMPANAN_WAJIB) {
                    if (preg_match('/^(\d{4})(0[1-9]|1[0-2])$/', $referensi) !== 1) {
                        $rowErrors[] = "Referensi periode SW '{$referensi}' tidak valid (gunakan YYYYMM, mis. 202612).";
                    } else {
                        $dedupKey = $groupKey.'|SW|'.$referensi;
                        if (isset($seenGroupItems[$dedupKey])) {
                            $rowErrors[] = "Duplikasi SW periode {$referensi} dengan baris {$seenGroupItems[$dedupKey]}.";
                        } else {
                            $tagihan = TagihanSimpananWajib::query()
                                ->where('anggota_id', $anggota->id)
                                ->where('periode', $referensi)
                                ->first();

                            if ($tagihan !== null) {
                                $sisaCents = max(0, $this->kasKoperasiService->toCents((string) $tagihan->sisa_tagihan));
                                if ($sisaCents === 0) {
                                    $rowErrors[] = 'Tagihan SW '.format_periode($referensi).' sudah LUNAS.';
                                } elseif ($nominalCents > $sisaCents) {
                                    $rowErrors[] = 'Nominal melebihi sisa tagihan SW '.format_periode($referensi).' ('.format_rupiah($sisaCents / 100).').';
                                } else {
                                    $seenGroupItems[$dedupKey] = $rowNum;
                                    $payloadItem = [
                                        'jenis_pembayaran' => DetailPembayaran::JENIS_SIMPANAN_WAJIB,
                                        'tagihan_sw_id' => $tagihan->id,
                                        'nominal_bayar' => $this->kasKoperasiService->formatCents($nominalCents),
                                    ];
                                }
                            } else {
                                $seenGroupItems[$dedupKey] = $rowNum;
                                $rowWarnings[] = 'Tagihan SW '.format_periode($referensi).' belum terbit (diproses sebagai bayar di muka).';
                                $payloadItem = [
                                    'jenis_pembayaran' => DetailPembayaran::JENIS_SIMPANAN_WAJIB,
                                    'periode_advance' => $referensi,
                                    'nominal_bayar' => $this->kasKoperasiService->formatCents($nominalCents),
                                ];
                            }
                        }
                    }
                } elseif ($jenis === DetailPembayaran::JENIS_CICILAN_PINJAMAN) {
                    $parts = explode('#', $referensi);
                    $nomorPinjaman = trim($parts[0]);
                    $cicilanKeTarget = isset($parts[1]) ? (int) trim($parts[1]) : null;

                    $pinjaman = Pinjaman::query()
                        ->where('anggota_id', $anggota->id)
                        ->where('nomor_pinjaman', $nomorPinjaman)
                        ->first();

                    if ($pinjaman === null) {
                        $rowErrors[] = "Pinjaman '{$nomorPinjaman}' tidak ditemukan untuk anggota {$nomorAnggota}.";
                    } else {
                        $cicilanQuery = CicilanPinjaman::query()
                            ->where('pinjaman_id', $pinjaman->id)
                            ->belumLunas()
                            ->orderBy('cicilan_ke');

                        if ($cicilanKeTarget !== null && $cicilanKeTarget > 0) {
                            $cicilanQuery->where('cicilan_ke', $cicilanKeTarget);
                        }

                        $cicilan = $cicilanQuery->first();
                        if ($cicilan === null) {
                            $rowErrors[] = "Tidak ada cicilan belum lunas untuk referensi '{$referensi}'.";
                        } else {
                            $dedupKey = $groupKey.'|CIC|'.$cicilan->id;
                            $sisaCents = max(0, $this->kasKoperasiService->toCents((string) $cicilan->sisa_tagihan));
                            if (isset($seenGroupItems[$dedupKey])) {
                                $rowErrors[] = "Duplikasi cicilan ke-{$cicilan->cicilan_ke} dengan baris {$seenGroupItems[$dedupKey]}.";
                            } elseif ($nominalCents > $sisaCents) {
                                $rowErrors[] = "Nominal melebihi sisa cicilan ke-{$cicilan->cicilan_ke} (".format_rupiah($sisaCents / 100).').';
                            } else {
                                $seenGroupItems[$dedupKey] = $rowNum;
                                $payloadItem = [
                                    'jenis_pembayaran' => DetailPembayaran::JENIS_CICILAN_PINJAMAN,
                                    'cicilan_pinjaman_id' => $cicilan->id,
                                    'nominal_bayar' => $this->kasKoperasiService->formatCents($nominalCents),
                                ];
                            }
                        }
                    }
                }
            }

            $action = $rowErrors !== [] ? 'ERROR' : 'CREATE';
            if ($action === 'ERROR') {
                $countError++;
                foreach ($rowErrors as $msg) {
                    $errors[] = ['row' => $rowNum, 'field' => 'pembayaran', 'message' => $msg];
                }
            } else {
                $countCreate++;
                $totalNominalCents += $nominalCents;
                $groups[$groupKey] = true;
            }

            $rows[] = [
                'row' => $rowNum,
                'action' => $action,
                'errors' => $rowErrors,
                'warnings' => $rowWarnings,
                'normalized' => [
                    'group_key' => $groupKey,
                    'anggota_id' => $anggota?->id,
                    'tanggal_bayar' => $tanggal?->toDateString(),
                    'metode_bayar' => $metode,
                    'catatan' => $catatan !== '' ? $catatan : 'Import setoran massal Excel/CSV',
                    'item' => $payloadItem,
                    'nominal_cents' => $nominalCents,
                ],
                'display' => [
                    'Tanggal' => $tanggal?->toDateString() ?? '-',
                    'Anggota' => $nomorAnggota.' — '.($anggota?->nama_lengkap ?? '-'),
                    'Metode' => $metode,
                    'Jenis' => $jenis,
                    'Referensi' => $referensi !== '' ? $referensi : '-',
                    'Nominal' => format_rupiah($nominalCents / 100),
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
                'akan_dilewati' => 0,
                'error' => $countError,
                'jumlah_struk' => count($groups),
                'total_nominal_cents' => $totalNominalCents,
                'total_nominal_label' => format_rupiah($totalNominalCents / 100),
            ],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array{dibuat: int, dilewati: int, jumlah_struk: int, total_nominal_cents: int}
     */
    public function commit(array $rows, User $admin): array
    {
        $grouped = [];
        $dilewati = 0;

        foreach ($rows as $entry) {
            if (($entry['action'] ?? '') === 'ERROR') {
                $dilewati++;

                continue;
            }

            $n = $entry['normalized'];
            $key = $n['group_key'];
            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'anggota_id' => $n['anggota_id'],
                    'tanggal_bayar' => $n['tanggal_bayar'],
                    'metode_bayar' => $n['metode_bayar'],
                    'catatan' => $n['catatan'],
                    'items' => [],
                ];
            }
            $grouped[$key]['items'][] = $n['item'];
        }

        $totalNominalCents = 0;
        $totalItem = 0;

        foreach ($grouped as $payload) {
            $pembayaran = $this->pembayaranService->prosesPembayaran($payload, $admin);
            $totalNominalCents += $this->kasKoperasiService->toCents((string) $pembayaran->total_bayar);
            $totalItem += count($payload['items']);
        }

        return [
            'dibuat' => $totalItem,
            'dilewati' => $dilewati,
            'jumlah_struk' => count($grouped),
            'total_nominal_cents' => $totalNominalCents,
        ];
    }
}
