<?php

namespace App\Services\Export;

use App\Models\CicilanPinjaman;
use App\Models\DetailPembayaran;
use App\Models\PembayaranAnggota;
use App\Models\Pinjaman;
use App\Models\SimpananAnggota;
use App\Models\TagihanSimpananWajib;
use App\Models\TransaksiKasUsaha;
use App\Models\User;
use App\Services\KasKoperasiService;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanExportService
{
    public function __construct(
        private readonly ExcelStyleHelper $styleHelper,
        private readonly KasKoperasiService $kasKoperasiService,
    ) {}

    /**
     * @return array<string, array{kode: string, judul: string, deskripsi: string, supports_csv: bool}>
     */
    public function katalog(): array
    {
        return [
            'anggota-simpanan' => [
                'kode' => 'R-1',
                'judul' => 'Rekap Anggota & Simpanan',
                'deskripsi' => 'Daftar anggota lengkap dengan Simpanan Pokok, Saldo SW Awal, Total SW, dan Total Simpanan Akhir.',
                'supports_csv' => true,
            ],
            'tagihan-sw' => [
                'kode' => 'R-2',
                'judul' => 'Tagihan & Tunggakan SW',
                'deskripsi' => 'Rincian tagihan Simpanan Wajib per bulan, status lunas/sebagian/belum bayar, beserta rekap tunggakan.',
                'supports_csv' => true,
            ],
            'pinjaman' => [
                'kode' => 'R-3',
                'judul' => 'Pinjaman & Piutang Berjalan',
                'deskripsi' => 'Daftar kontrak pinjaman uang/barang beserta sheet jadwal cicilan lengkap & sisa piutang.',
                'supports_csv' => true,
            ],
            'pembayaran' => [
                'kode' => 'R-4',
                'judul' => 'Riwayat Setoran / Pembayaran',
                'deskripsi' => 'Seluruh struk pembayaran anggota beserta sheet rincian alokasi SP, SW, dan cicilan pinjaman.',
                'supports_csv' => true,
            ],
            'kas-usaha' => [
                'kode' => 'R-5',
                'judul' => 'Buku Kas Usaha',
                'deskripsi' => 'Arus kas masuk/keluar operasional & usaha lengkap dengan kolom Debit, Kredit, dan Saldo Berjalan.',
                'supports_csv' => true,
            ],
            'tutup-buku' => [
                'kode' => 'R-6',
                'judul' => 'Laporan Tutup Buku (Multi-Sheet)',
                'deskripsi' => 'Paket Excel 6 sheet siap RAT: Ringkasan Eksekutif, Simpanan, Tunggakan SW, Piutang, Setoran, & Kas Usaha.',
                'supports_csv' => false,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function export(string $jenis, string $format, array $filters = []): StreamedResponse
    {
        $katalog = $this->katalog();
        abort_unless(isset($katalog[$jenis]), 404, 'Jenis laporan tidak ditemukan.');

        $format = strtolower($format) === 'csv' && $katalog[$jenis]['supports_csv'] ? 'csv' : 'xlsx';
        $filename = "laporan_{$jenis}_".now('Asia/Jakarta')->format('Ymd_His').".{$format}";

        if ($format === 'csv') {
            return $this->exportCsv($jenis, $filters, $filename);
        }

        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator('Koperasi Jasa Berkah Saciba')
            ->setTitle($katalog[$jenis]['judul']);

        match ($jenis) {
            'anggota-simpanan' => $this->buildAnggotaSimpananSheet($spreadsheet->getActiveSheet(), $filters),
            'tagihan-sw' => $this->buildTagihanSwSheets($spreadsheet, $filters),
            'pinjaman' => $this->buildPinjamanSheets($spreadsheet, $filters),
            'pembayaran' => $this->buildPembayaranSheets($spreadsheet, $filters),
            'kas-usaha' => $this->buildKasUsahaSheet($spreadsheet->getActiveSheet(), $filters),
            'tutup-buku' => $this->buildTutupBukuSheets($spreadsheet, $filters),
        };

        $spreadsheet->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function exportCsv(string $jenis, array $filters, string $filename): StreamedResponse
    {
        [$headers, $rows] = match ($jenis) {
            'anggota-simpanan' => $this->rawAnggotaSimpanan($filters),
            'tagihan-sw' => $this->rawTagihanSw($filters),
            'pinjaman' => $this->rawPinjaman($filters),
            'pembayaran' => $this->rawPembayaran($filters),
            'kas-usaha' => $this->rawKasUsaha($filters),
        };

        return response()->streamDownload(function () use ($headers, $rows): void {
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($v) => is_string($v) ? $this->styleHelper->sanitizeFormula($v) : $v, $row));
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function buildAnggotaSimpananSheet(Worksheet $sheet, array $filters): void
    {
        $sheet->setTitle('Anggota & Simpanan');
        [$headers, $rows] = $this->rawAnggotaSimpanan($filters);
        $subtitle = 'Status: '.($filters['status'] ?? 'SEMUA').' · Dicetak: '.now('Asia/Jakarta')->translatedFormat('d F Y, H:i').' WIB';

        $this->renderTableSheet($sheet, 'Rekap Anggota & Simpanan', $subtitle, $headers, $rows, [9, 11, 12, 13], [9, 11, 12, 13]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function buildTagihanSwSheets(Spreadsheet $spreadsheet, array $filters): void
    {
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Tagihan SW Detail');
        [$headers, $rows] = $this->rawTagihanSw($filters);
        $subtitle = 'Status: '.($filters['status'] ?? 'SEMUA')
            .' · Periode: '.($filters['periode_dari'] ?? 'Awal').' s.d. '.($filters['periode_sampai'] ?? 'Terbaru')
            .' · Dicetak: '.now('Asia/Jakarta')->translatedFormat('d F Y, H:i').' WIB';

        $this->renderTableSheet($sheet1, 'Tagihan & Tunggakan Simpanan Wajib', $subtitle, $headers, $rows, [5, 6, 7], [5, 6, 7]);

        $rekapQuery = TagihanSimpananWajib::query()
            ->with('anggota:id,nomor_anggota,nama_lengkap,status')
            ->belumLunas()
            ->orderBy('anggota_id')
            ->get()
            ->groupBy('anggota_id');

        $rekapHeaders = ['No', 'Nomor Anggota', 'Nama Lengkap', 'Status Anggota', 'Jumlah Bulan Tunggakan', 'Total Tunggakan'];
        $rekapRows = [];
        $no = 1;
        foreach ($rekapQuery as $items) {
            $anggota = $items->first()?->anggota;
            $rekapRows[] = [
                $no++,
                $anggota?->nomor_anggota ?? '-',
                $anggota?->nama_lengkap ?? '-',
                $anggota?->status ?? '-',
                $items->count(),
                round($items->sum(fn (TagihanSimpananWajib $t): float => (float) $t->sisa_tagihan), 2),
            ];
        }

        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Rekap Tunggakan');
        $this->renderTableSheet($sheet2, 'Rekap Tunggakan SW per Anggota', 'Hanya menampilkan anggota dengan tagihan BELUM_BAYAR atau SEBAGIAN.', $rekapHeaders, $rekapRows, [6], [5, 6]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function buildPinjamanSheets(Spreadsheet $spreadsheet, array $filters): void
    {
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Daftar Pinjaman');
        [$headers, $rows] = $this->rawPinjaman($filters);
        $subtitle = 'Jenis: '.($filters['jenis_pinjaman'] ?? 'SEMUA')
            .' · Status: '.($filters['status'] ?? 'SEMUA')
            .' · Dicetak: '.now('Asia/Jakarta')->translatedFormat('d F Y, H:i').' WIB';

        $this->renderTableSheet($sheet1, 'Daftar Pinjaman & Piutang', $subtitle, $headers, $rows, [5, 7, 8, 9], [5, 7, 8, 9], [6]);

        $cicilanList = CicilanPinjaman::query()
            ->with('pinjaman.anggota:id,nomor_anggota,nama_lengkap')
            ->when(
                ! empty($filters['status']) && $filters['status'] !== 'SEMUA',
                fn ($q) => $q->whereHas('pinjaman', fn ($pq) => $pq->where('status', $filters['status'])),
            )
            ->orderBy('pinjaman_id')
            ->orderBy('cicilan_ke')
            ->get();

        $cHeaders = ['Nomor Pinjaman', 'Nomor Anggota', 'Nama Anggota', 'Cicilan Ke', 'Jatuh Tempo', 'Nominal Tagihan', 'Nominal Terbayar', 'Sisa Tagihan', 'Status', 'Tanggal Bayar'];
        $cRows = [];
        foreach ($cicilanList as $c) {
            $cRows[] = [
                $c->pinjaman->nomor_pinjaman,
                $c->pinjaman->anggota->nomor_anggota,
                $c->pinjaman->anggota->nama_lengkap,
                $c->cicilan_ke,
                $c->jatuh_tempo->toDateString(),
                (float) $c->nominal_tagihan,
                (float) $c->nominal_terbayar,
                (float) $c->sisa_tagihan,
                $c->status,
                $c->tanggal_bayar?->format('Y-m-d H:i') ?? '-',
            ];
        }

        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Jadwal Cicilan');
        $this->renderTableSheet($sheet2, 'Detail Jadwal Angsuran Pinjaman', 'Seluruh jadwal angsuran sesuai filter pinjaman.', $cHeaders, $cRows, [6, 7, 8], [6, 7, 8]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function buildPembayaranSheets(Spreadsheet $spreadsheet, array $filters): void
    {
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Header Struk');
        [$headers, $rows] = $this->rawPembayaran($filters);
        $subtitle = 'Metode: '.($filters['metode_bayar'] ?? 'SEMUA')
            .' · Rentang: '.($filters['tanggal_dari'] ?? 'Awal').' s.d. '.($filters['tanggal_sampai'] ?? 'Terbaru')
            .' · Dicetak: '.now('Asia/Jakarta')->translatedFormat('d F Y, H:i').' WIB';

        $this->renderTableSheet($sheet1, 'Riwayat Setoran / Pembayaran Anggota', $subtitle, $headers, $rows, [6], [6, 7]);

        $detailQuery = DetailPembayaran::query()
            ->with(['pembayaran.anggota:id,nomor_anggota,nama_lengkap', 'tagihanSimpananWajib', 'cicilanPinjaman.pinjaman'])
            ->whereHas('pembayaran', function ($q) use ($filters): void {
                if (! empty($filters['tanggal_dari'])) {
                    $q->whereDate('tanggal_bayar', '>=', $filters['tanggal_dari']);
                }
                if (! empty($filters['tanggal_sampai'])) {
                    $q->whereDate('tanggal_bayar', '<=', $filters['tanggal_sampai']);
                }
                if (! empty($filters['metode_bayar']) && $filters['metode_bayar'] !== 'SEMUA') {
                    $q->where('metode_bayar', $filters['metode_bayar']);
                }
            })
            ->get();

        $dHeaders = ['Nomor Transaksi', 'Tanggal Bayar', 'Nomor Anggota', 'Nama Anggota', 'Jenis Alokasi', 'Referensi', 'Nominal Dialokasikan'];
        $dRows = [];
        foreach ($detailQuery as $d) {
            $ref = match ($d->jenis_pembayaran) {
                DetailPembayaran::JENIS_SIMPANAN_POKOK => 'Pelunasan Simpanan Pokok',
                DetailPembayaran::JENIS_SIMPANAN_WAJIB => $d->tagihanSimpananWajib ? 'SW '.format_periode($d->tagihanSimpananWajib->periode) : '-',
                DetailPembayaran::JENIS_CICILAN_PINJAMAN => $d->cicilanPinjaman
                    ? $d->cicilanPinjaman->pinjaman->nomor_pinjaman.' #'.$d->cicilanPinjaman->cicilan_ke
                    : '-',
                default => '-',
            };
            $dRows[] = [
                $d->pembayaran->nomor_transaksi,
                $d->pembayaran->tanggal_bayar->format('Y-m-d H:i'),
                $d->pembayaran->anggota->nomor_anggota,
                $d->pembayaran->anggota->nama_lengkap,
                $d->jenis_pembayaran,
                $ref,
                (float) $d->nominal_bayar,
            ];
        }

        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Rincian Alokasi');
        $this->renderTableSheet($sheet2, 'Rincian Alokasi Pembayaran Anggota', 'Breakdown setiap pos pembayaran (Simpanan Pokok, SW, Cicilan Pinjaman).', $dHeaders, $dRows, [7], [7]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function buildKasUsahaSheet(Worksheet $sheet, array $filters): void
    {
        $sheet->setTitle('Buku Kas Usaha');
        [$headers, $rows] = $this->rawKasUsaha($filters);
        $subtitle = 'Arus: '.($filters['jenis_arus'] ?? 'SEMUA')
            .' · Kategori: '.($filters['kategori'] ?? 'SEMUA')
            .' · Dicetak: '.now('Asia/Jakarta')->translatedFormat('d F Y, H:i').' WIB';

        $this->renderTableSheet($sheet, 'Buku Kas Usaha Koperasi', $subtitle, $headers, $rows, [7, 8, 9], [7, 8]);

        $startRow = 5;
        $endRow = $startRow + count($rows) - 1;
        if ($endRow >= $startRow) {
            for ($r = $startRow; $r <= $endRow; $r++) {
                $formula = $r === $startRow ? "=G{$r}-H{$r}" : '=I'.($r - 1)."+G{$r}-H{$r}";
                $sheet->setCellValue("I{$r}", $formula);
                $sheet->getStyle("I{$r}")->getNumberFormat()->setFormatCode(ExcelStyleHelper::FORMAT_RUPIAH);
            }
            $totalRow = $endRow + 1;
            $sheet->setCellValue("I{$totalRow}", "=G{$totalRow}-H{$totalRow}");
            $sheet->getStyle("I{$totalRow}")->getNumberFormat()->setFormatCode(ExcelStyleHelper::FORMAT_RUPIAH);
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function buildTutupBukuSheets(Spreadsheet $spreadsheet, array $filters): void
    {
        $exec = $spreadsheet->getActiveSheet();
        $exec->setTitle('Ringkasan Eksekutif');

        $ringkasanKas = $this->kasKoperasiService->ringkasanKas();
        $totalSpLunasCents = $this->kasKoperasiService->toCents(
            SimpananAnggota::query()->where('status_simpanan_pokok', SimpananAnggota::STATUS_POKOK_LUNAS)->sum('nominal_simpanan_pokok'),
        );
        $totalSwCents = $this->kasKoperasiService->toCents(SimpananAnggota::query()->sum('total_simpanan_wajib'));
        $totalPiutangCents = $this->kasKoperasiService->toCents(Pinjaman::query()->berjalan()->sum('sisa_tagihan'));
        $jmlAktif = User::query()->where('status', User::STATUS_AKTIF)->count();
        $jmlKeluar = User::query()->where('status', User::STATUS_KELUAR)->count();

        $this->styleHelper->styleReportBanner(
            $exec,
            'Laporan Tutup Buku Keuangan',
            'Ringkasan Eksekutif · Dicetak: '.now('Asia/Jakarta')->translatedFormat('d F Y, H:i').' WIB',
            3,
        );

        $kpiRows = [
            ['Indikator Keuangan & Keanggotaan', 'Nilai', 'Keterangan'],
            ['Total Kas Koperasi', $ringkasanKas['total_kas_koperasi_cents'] / 100, 'Saldo kas bersih real-time'],
            ['Total Kas Masuk', ($ringkasanKas['total_pembayaran_anggota_cents'] + $ringkasanKas['total_kas_usaha_masuk_cents']) / 100, 'Setoran anggota + kas usaha masuk'],
            ['Total Kas Keluar', ($ringkasanKas['total_kas_usaha_keluar_cents'] + $ringkasanKas['total_pencairan_pinjaman_baru_cents']) / 100, 'Kas usaha keluar + pencairan pinjaman baru'],
            ['Total Dana Simpanan Anggota', ($totalSpLunasCents + $totalSwCents) / 100, 'SP Lunas + akumulasi seluruh SW'],
            ['  - Simpanan Pokok (LUNAS)', $totalSpLunasCents / 100, 'Seluruh anggota dengan SP lunas'],
            ['  - Total Simpanan Wajib', $totalSwCents / 100, 'Saldo SW awal + setoran berjalan'],
            ['Total Piutang Pinjaman Berjalan', $totalPiutangCents / 100, 'Sisa tagihan seluruh kontrak BERJALAN'],
            ['Jumlah Anggota Aktif', $jmlAktif, 'Orang'],
            ['Jumlah Anggota Keluar (Soft-Exit)', $jmlKeluar, 'Orang'],
        ];

        $this->styleHelper->styleTableHeader($exec, 'A4:C4');
        $rowNum = 4;
        foreach ($kpiRows as $idx => $kr) {
            $exec->setCellValueExplicit("A{$rowNum}", $kr[0], DataType::TYPE_STRING);
            if ($idx === 0) {
                $exec->setCellValueExplicit("B{$rowNum}", $kr[1], DataType::TYPE_STRING);
            } else {
                $exec->setCellValue("B{$rowNum}", $kr[1]);
                $isCount = str_starts_with($kr[0], 'Jumlah Anggota');
                $exec->getStyle("B{$rowNum}")->getNumberFormat()->setFormatCode(
                    $isCount ? ExcelStyleHelper::FORMAT_NUMBER : ExcelStyleHelper::FORMAT_RUPIAH,
                );
            }
            $exec->setCellValueExplicit("C{$rowNum}", $kr[2], DataType::TYPE_STRING);
            $rowNum++;
        }
        $this->styleHelper->styleDataTable($exec, 'A5:C13', 5, 13, 3);
        $this->styleHelper->autoFitColumns($exec, 3, 24);
        $this->styleHelper->configureLandscapePrint($exec);

        $this->buildAnggotaSimpananSheet($spreadsheet->createSheet(), []);

        $sheetSw = $spreadsheet->createSheet();
        $sheetSw->setTitle('Tunggakan SW');
        [$swHeaders, $swRows] = $this->rawTagihanSw(['status' => 'BELUM_LUNAS']);
        $this->renderTableSheet($sheetSw, 'Tunggakan Simpanan Wajib', 'Tagihan berstatus BELUM_BAYAR dan SEBAGIAN.', $swHeaders, $swRows, [5, 6, 7], [5, 6, 7]);

        $sheetPinj = $spreadsheet->createSheet();
        $sheetPinj->setTitle('Piutang Pinjaman');
        [$pHeaders, $pRows] = $this->rawPinjaman(['status' => Pinjaman::STATUS_BERJALAN]);
        $this->renderTableSheet($sheetPinj, 'Piutang Pinjaman Berjalan', 'Seluruh kontrak pinjaman berstatus BERJALAN.', $pHeaders, $pRows, [5, 7, 8, 9], [5, 7, 8, 9], [6]);

        $sheetSetoran = $spreadsheet->createSheet();
        $sheetSetoran->setTitle('Setoran Anggota');
        [$bHeaders, $bRows] = $this->rawPembayaran($filters);
        $this->renderTableSheet($sheetSetoran, 'Riwayat Setoran Anggota', 'Daftar seluruh struk pembayaran anggota.', $bHeaders, $bRows, [6], [6, 7]);

        $this->buildKasUsahaSheet($spreadsheet->createSheet(), $filters);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: list<string>, 1: list<list<int|float|string>>}
     */
    private function rawAnggotaSimpanan(array $filters): array
    {
        $query = User::query()->with('simpanan')->orderBy('nomor_anggota');
        if (! empty($filters['status']) && in_array($filters['status'], [User::STATUS_AKTIF, User::STATUS_KELUAR], true)) {
            $query->where('status', $filters['status']);
        }

        $headers = [
            'No', 'Nomor Anggota', 'Nama Lengkap', 'No. HP', 'Status', 'Peran',
            'Tgl Gabung', 'Tgl Keluar', 'Simpanan Pokok', 'Status SP',
            'Saldo SW Awal', 'Total SW', 'Total Simpanan Akhir', 'Periode SW Terakhir',
        ];

        $rows = [];
        $no = 1;
        foreach ($query->get() as $u) {
            $s = $u->simpanan;
            $rows[] = [
                $no++, $u->nomor_anggota, $u->nama_lengkap, $u->no_hp, $u->status, $u->peran,
                $u->tanggal_gabung?->toDateString() ?? '-', $u->tanggal_keluar?->toDateString() ?? '-',
                (float) ($s?->nominal_simpanan_pokok ?? 0),
                $s?->status_simpanan_pokok ?? SimpananAnggota::STATUS_POKOK_BELUM_BAYAR,
                (float) ($s?->saldo_sw_awal ?? 0), (float) ($s?->total_simpanan_wajib ?? 0),
                (float) ($s?->total_simpanan_akhir ?? 0), $s?->periode_sw_terakhir ?? '-',
            ];
        }

        return [$headers, $rows];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: list<string>, 1: list<list<int|float|string>>}
     */
    private function rawTagihanSw(array $filters): array
    {
        $query = TagihanSimpananWajib::query()
            ->with('anggota:id,nomor_anggota,nama_lengkap,status')
            ->orderByDesc('periode')
            ->orderBy('anggota_id');

        $status = strtoupper((string) ($filters['status'] ?? 'SEMUA'));
        if ($status === 'BELUM_LUNAS') {
            $query->belumLunas();
        } elseif (in_array($status, [TagihanSimpananWajib::STATUS_BELUM_BAYAR, TagihanSimpananWajib::STATUS_SEBAGIAN, TagihanSimpananWajib::STATUS_LUNAS], true)) {
            $query->where('status', $status);
        }

        if (! empty($filters['periode_dari']) && preg_match('/^\d{6}$/', (string) $filters['periode_dari']) === 1) {
            $query->where('periode', '>=', (string) $filters['periode_dari']);
        }
        if (! empty($filters['periode_sampai']) && preg_match('/^\d{6}$/', (string) $filters['periode_sampai']) === 1) {
            $query->where('periode', '<=', (string) $filters['periode_sampai']);
        }

        $headers = ['Periode', 'Nomor Anggota', 'Nama Lengkap', 'Status Anggota', 'Nominal Tagihan', 'Terbayar', 'Sisa Tagihan', 'Status', 'Tanggal Lunas'];
        $rows = [];
        foreach ($query->get() as $t) {
            $rows[] = [
                $t->periode, $t->anggota?->nomor_anggota ?? '-', $t->anggota?->nama_lengkap ?? '-',
                $t->anggota?->status ?? '-', (float) $t->nominal_tagihan, (float) $t->nominal_terbayar,
                (float) $t->sisa_tagihan, $t->status, $t->tanggal_lunas?->format('Y-m-d') ?? '-',
            ];
        }

        return [$headers, $rows];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: list<string>, 1: list<list<int|float|string>>}
     */
    private function rawPinjaman(array $filters): array
    {
        $query = Pinjaman::query()
            ->with('anggota:id,nomor_anggota,nama_lengkap')
            ->withCount([
                'cicilan',
                'cicilan as cicilan_lunas_count' => fn ($q) => $q->where('status', CicilanPinjaman::STATUS_LUNAS),
            ])
            ->orderByDesc('tanggal_cair');

        if (! empty($filters['jenis_pinjaman']) && in_array($filters['jenis_pinjaman'], [Pinjaman::JENIS_UANG, Pinjaman::JENIS_BARANG], true)) {
            $query->where('jenis_pinjaman', $filters['jenis_pinjaman']);
        }
        if (! empty($filters['status']) && in_array($filters['status'], [Pinjaman::STATUS_BERJALAN, Pinjaman::STATUS_LUNAS], true)) {
            $query->where('status', $filters['status']);
        }

        $headers = [
            'Nomor Pinjaman', 'Anggota', 'Jenis', 'Nama Barang', 'Pokok', 'Margin (%)',
            'Total Tagihan', 'Terbayar', 'Sisa Tagihan', 'Tenor (Bln)', 'Progres Cicilan',
            'Status', 'Tgl Cair', 'Migrasi', 'Keterangan',
        ];
        $rows = [];
        foreach ($query->get() as $p) {
            $terbayar = max(0, (float) $p->total_tagihan - (float) $p->sisa_tagihan);
            $rows[] = [
                $p->nomor_pinjaman, $p->anggota->nomor_anggota.' — '.$p->anggota->nama_lengkap,
                $p->jenis_pinjaman, $p->nama_barang ?? '-', (float) $p->pokok_pinjaman,
                (float) $p->persen_margin, (float) $p->total_tagihan, round($terbayar, 2),
                (float) $p->sisa_tagihan, $p->tenor_bulan, "{$p->cicilan_lunas_count}/{$p->cicilan_count}",
                $p->status, $p->tanggal_cair->toDateString(), $p->is_migrasi ? 'YA' : 'TIDAK', $p->keterangan ?? '-',
            ];
        }

        return [$headers, $rows];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: list<string>, 1: list<list<int|float|string>>}
     */
    private function rawPembayaran(array $filters): array
    {
        $query = PembayaranAnggota::query()
            ->with(['anggota:id,nomor_anggota,nama_lengkap', 'diinputOleh:id,nama_lengkap'])
            ->withCount('detailPembayaran')
            ->orderByDesc('tanggal_bayar');

        if (! empty($filters['tanggal_dari'])) {
            $query->whereDate('tanggal_bayar', '>=', $filters['tanggal_dari']);
        }
        if (! empty($filters['tanggal_sampai'])) {
            $query->whereDate('tanggal_bayar', '<=', $filters['tanggal_sampai']);
        }
        if (! empty($filters['metode_bayar']) && in_array($filters['metode_bayar'], [PembayaranAnggota::METODE_TUNAI, PembayaranAnggota::METODE_TRANSFER], true)) {
            $query->where('metode_bayar', $filters['metode_bayar']);
        }

        $headers = ['Nomor Transaksi', 'Tanggal Bayar', 'Nomor Anggota', 'Nama Anggota', 'Metode', 'Total Bayar', 'Jumlah Item', 'Catatan', 'Diinput Oleh'];
        $rows = [];
        foreach ($query->get() as $p) {
            $rows[] = [
                $p->nomor_transaksi, $p->tanggal_bayar->format('Y-m-d H:i'), $p->anggota->nomor_anggota,
                $p->anggota->nama_lengkap, $p->metode_bayar, (float) $p->total_bayar,
                $p->detail_pembayaran_count, $p->catatan ?? '-', $p->diinputOleh?->nama_lengkap ?? '-',
            ];
        }

        return [$headers, $rows];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: list<string>, 1: list<list<int|float|string>>}
     */
    private function rawKasUsaha(array $filters): array
    {
        $query = TransaksiKasUsaha::query()
            ->with('diinputOleh:id,nama_lengkap')
            ->orderBy('tanggal_transaksi')
            ->orderBy('created_at');

        if (! empty($filters['tanggal_dari'])) {
            $query->whereDate('tanggal_transaksi', '>=', $filters['tanggal_dari']);
        }
        if (! empty($filters['tanggal_sampai'])) {
            $query->whereDate('tanggal_transaksi', '<=', $filters['tanggal_sampai']);
        }
        if (! empty($filters['jenis_arus']) && in_array($filters['jenis_arus'], [TransaksiKasUsaha::ARUS_MASUK, TransaksiKasUsaha::ARUS_KELUAR], true)) {
            $query->where('jenis_arus', $filters['jenis_arus']);
        }
        if (! empty($filters['kategori']) && $filters['kategori'] !== 'SEMUA') {
            $query->where('kategori', strtoupper((string) $filters['kategori']));
        }

        $headers = ['No', 'Nomor Transaksi', 'Tanggal', 'Arus Kas', 'Kategori', 'Keterangan', 'Debit (Masuk)', 'Kredit (Keluar)', 'Saldo Berjalan', 'Dicatat Oleh'];
        $rows = [];
        $saldo = 0.0;
        $no = 1;
        foreach ($query->get() as $k) {
            $masuk = $k->jenis_arus === TransaksiKasUsaha::ARUS_MASUK ? (float) $k->nominal : 0.0;
            $keluar = $k->jenis_arus === TransaksiKasUsaha::ARUS_KELUAR ? (float) $k->nominal : 0.0;
            $saldo = $saldo + $masuk - $keluar;
            $rows[] = [
                $no++, $k->nomor_transaksi, $k->tanggal_transaksi->toDateString(), $k->jenis_arus,
                $k->kategori, $k->keterangan, $masuk, $keluar, round($saldo, 2),
                $k->diinputOleh?->nama_lengkap ?? '-',
            ];
        }

        return [$headers, $rows];
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<int|float|string>>  $rows
     * @param  list<int>  $rupiahCols
     * @param  list<int>  $sumCols
     * @param  list<int>  $percentCols
     */
    private function renderTableSheet(
        Worksheet $sheet,
        string $title,
        string $subtitle,
        array $headers,
        array $rows,
        array $rupiahCols = [],
        array $sumCols = [],
        array $percentCols = [],
    ): void {
        $colCount = count($headers);
        $lastCol = Coordinate::stringFromColumnIndex($colCount);

        $this->styleHelper->styleReportBanner($sheet, $title, $subtitle, $colCount);

        foreach ($headers as $idx => $h) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValueExplicit($col.'4', $h, DataType::TYPE_STRING);
        }
        $this->styleHelper->styleTableHeader($sheet, "A4:{$lastCol}4");
        $sheet->getRowDimension(4)->setRowHeight(24);
        $sheet->freezePane('A5');

        $rowNum = 5;
        foreach ($rows as $dataRow) {
            foreach ($dataRow as $idx => $val) {
                $colIdx = $idx + 1;
                $col = Coordinate::stringFromColumnIndex($colIdx);
                if (is_int($val) || is_float($val)) {
                    $sheet->setCellValue($col.$rowNum, $val);
                    if (in_array($colIdx, $rupiahCols, true)) {
                        $sheet->getStyle($col.$rowNum)->getNumberFormat()->setFormatCode(ExcelStyleHelper::FORMAT_RUPIAH);
                        $sheet->getStyle($col.$rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    } elseif (in_array($colIdx, $percentCols, true)) {
                        $sheet->getStyle($col.$rowNum)->getNumberFormat()->setFormatCode(ExcelStyleHelper::FORMAT_PERCENT);
                    } else {
                        $sheet->getStyle($col.$rowNum)->getNumberFormat()->setFormatCode(ExcelStyleHelper::FORMAT_NUMBER);
                    }
                } else {
                    $sheet->setCellValueExplicit($col.$rowNum, $this->styleHelper->sanitizeFormula((string) $val), DataType::TYPE_STRING);
                }
            }
            $rowNum++;
        }

        $endDataRow = $rowNum - 1;
        if ($endDataRow >= 5) {
            $this->styleHelper->styleDataTable($sheet, "A5:{$lastCol}{$endDataRow}", 5, $endDataRow, $colCount);
            $sheet->setAutoFilter("A4:{$lastCol}{$endDataRow}");

            if ($sumCols !== []) {
                $totalRow = $rowNum;
                $sheet->setCellValueExplicit("A{$totalRow}", 'TOTAL', DataType::TYPE_STRING);
                foreach ($sumCols as $colIdx) {
                    $col = Coordinate::stringFromColumnIndex($colIdx);
                    $sheet->setCellValue("{$col}{$totalRow}", "=SUM({$col}5:{$col}{$endDataRow})");
                    $sheet->getStyle("{$col}{$totalRow}")->getNumberFormat()->setFormatCode(
                        in_array($colIdx, $rupiahCols, true)
                            ? ExcelStyleHelper::FORMAT_RUPIAH
                            : ExcelStyleHelper::FORMAT_NUMBER,
                    );
                    $sheet->getStyle("{$col}{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                }
                $this->styleHelper->styleTotalRow($sheet, "A{$totalRow}:{$lastCol}{$totalRow}");
            }
        } else {
            $sheet->setCellValueExplicit('A5', 'Tidak ada data untuk filter ini.', DataType::TYPE_STRING);
        }

        $this->styleHelper->autoFitColumns($sheet, $colCount, 12, 40);
        $this->styleHelper->configureLandscapePrint($sheet);
    }
}
