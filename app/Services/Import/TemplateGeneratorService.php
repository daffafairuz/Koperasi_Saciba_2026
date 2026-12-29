<?php

namespace App\Services\Import;

use App\Models\ImportLog;
use App\Services\Export\ExcelStyleHelper;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TemplateGeneratorService
{
    public function __construct(
        private readonly ExcelStyleHelper $styleHelper,
    ) {}

    /**
     * @return array<string, array{
     *     filename: string,
     *     sheet_title: string,
     *     headers: list<string>,
     *     samples: list<list<int|float|string>>,
     *     notes: list<string>
     * }>
     */
    public function definitions(): array
    {
        return [
            ImportLog::JENIS_ANGGOTA_SW => [
                'filename' => 'template_anggota_sw',
                'sheet_title' => 'Anggota_sw',
                'headers' => [
                    'nomor_anggota', 'nama_lengkap', 'no_hp', 'peran', 'status',
                    'wajib_simpanan', 'tanggal_gabung', 'tanggal_keluar',
                    'nominal_simpanan_pokok', 'status_simpanan_pokok', 'saldo_sw_awal',
                ],
                'samples' => [
                    ['K.30.001', 'Contoh Anggota Aktif', '081234567890', 'ANGGOTA', 'AKTIF', 'YA', '2024-01-15', '', 100000, 'LUNAS', 1500000],
                    ['K.30.002', 'Contoh Anggota Keluar', '081298765432', 'ANGGOTA', 'KELUAR', 'YA', '2022-03-01', '2025-12-31', 100000, 'LUNAS', 2000000],
                ],
                'notes' => [
                    'Kolom wajib: nomor_anggota, nama_lengkap.',
                    'no_hp otomatis dinormalisasi (+62/62/8 -> 08...). Bila kosong akan diberi nomor placeholder 08000...',
                    'status: AKTIF atau KELUAR. peran: ANGGOTA atau ADMIN. wajib_simpanan: YA atau TIDAK.',
                    'status_simpanan_pokok: LUNAS atau BELUM_BAYAR.',
                ],
            ],
            ImportLog::JENIS_PIUTANG => [
                'filename' => 'template_piutang_migrasi',
                'sheet_title' => 'Piutang',
                'headers' => [
                    'nomor_pinjaman', 'nomor_anggota', 'jenis_pinjaman', 'nama_barang',
                    'pokok_pinjaman', 'persen_margin', 'sisa_tagihan', 'sisa_tenor',
                    'tanggal_cair', 'keterangan',
                ],
                'samples' => [
                    ['PJM-MIG-001', 'K.30.001', 'UANG', '', 3000000, 0, 1500000, 3, '2025-09-01', 'Sisa pinjaman uang tutup buku'],
                    ['PJM-MIG-002', 'K.30.001', 'BARANG', 'Kulkas 2 Pintu', 4000000, 30, 2600000, 6, '2025-08-01', 'Sisa cicilan barang tenor >10 bln'],
                ],
                'notes' => [
                    'Kolom wajib: nomor_anggota, jenis_pinjaman (UANG/BARANG), sisa_tagihan, sisa_tenor (1-60).',
                    'nomor_anggota harus sudah terdaftar di database.',
                    'nama_barang wajib diisi jika jenis_pinjaman = BARANG.',
                    'Pinjaman migrasi ditandai is_migrasi = true dan tidak memotong saldo kas berjalan.',
                ],
            ],
            ImportLog::JENIS_KAS_USAHA => [
                'filename' => 'template_kas_usaha',
                'sheet_title' => 'Kas_Usaha',
                'headers' => [
                    'tanggal_transaksi', 'jenis_arus', 'kategori', 'nominal', 'keterangan', 'kode_referensi',
                ],
                'samples' => [
                    ['2026-12-01', 'MASUK', 'USAHA_WARUNG', 2500000, 'Omzet penjualan warung minggu 1', 'KAS-IMP-202612-001'],
                    ['2026-12-05', 'KELUAR', 'BIAYA_OPERASIONAL', 350000, 'Pembelian ATK & listrik sekretariat', 'KAS-IMP-202612-002'],
                ],
                'notes' => [
                    'Seluruh kolom wajib kecuali kode_referensi (direkomendasikan diisi agar anti-duplikat saat upload ulang).',
                    'jenis_arus: MASUK atau KELUAR. Format tanggal: YYYY-MM-DD atau DD/MM/YYYY.',
                    'Kategori umum: USAHA_WARUNG, SEWA_KANTIN, BIAYA_OPERASIONAL, THR, SALDO_AWAL, LAINNYA.',
                ],
            ],
            ImportLog::JENIS_PEMBAYARAN => [
                'filename' => 'template_setoran_pembayaran',
                'sheet_title' => 'Setoran',
                'headers' => [
                    'tanggal_bayar', 'nomor_anggota', 'metode_bayar', 'jenis_pembayaran',
                    'referensi', 'nominal_bayar', 'catatan',
                ],
                'samples' => [
                    ['2026-12-28', 'K.10.101', 'TRANSFER', 'SIMPANAN_WAJIB', '202612', 50000, 'Setoran kolektif Desember 2026'],
                    ['2026-12-28', 'K.10.104', 'TUNAI', 'CICILAN_PINJAMAN', 'PJM-MIG-2026-001', 250000, 'Pelunasan sisa cicilan tertua'],
                ],
                'notes' => [
                    'Baris dengan tanggal_bayar + nomor_anggota + metode_bayar yang sama otomatis digabung menjadi 1 struk.',
                    'jenis_pembayaran: SIMPANAN_POKOK, SIMPANAN_WAJIB, atau CICILAN_PINJAMAN.',
                    'referensi: kosong untuk SP; YYYYMM untuk SW (mendukung bayar di muka); nomor_pinjaman (atau nomor_pinjaman#cicilan_ke) untuk Cicilan.',
                ],
            ],
        ];
    }

    public function download(string $jenis, string $format): StreamedResponse
    {
        $defs = $this->definitions();
        abort_unless(isset($defs[$jenis]), 404, 'Jenis template import tidak ditemukan.');

        $def = $defs[$jenis];

        return strtolower($format) === 'csv' ? $this->downloadCsv($def) : $this->downloadXlsx($def);
    }

    /**
     * @param  array{filename: string, sheet_title: string, headers: list<string>, samples: list<list<int|float|string>>, notes: list<string>}  $def
     */
    private function downloadCsv(array $def): StreamedResponse
    {
        return response()->streamDownload(function () use ($def): void {
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $def['headers']);
            foreach ($def['samples'] as $sample) {
                fputcsv($out, array_map(fn ($v) => is_string($v) ? $this->styleHelper->sanitizeFormula($v) : $v, $sample));
            }
            fclose($out);
        }, $def['filename'].'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  array{filename: string, sheet_title: string, headers: list<string>, samples: list<list<int|float|string>>, notes: list<string>}  $def
     */
    private function downloadXlsx(array $def): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($def['sheet_title']);

        $lastCol = Coordinate::stringFromColumnIndex(count($def['headers']));

        foreach ($def['headers'] as $idx => $header) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValueExplicit($col.'1', $header, DataType::TYPE_STRING);
        }

        $this->styleHelper->styleTableHeader($sheet, 'A1:'.$lastCol.'1');
        $sheet->freezePane('A2');

        $rowNum = 2;
        foreach ($def['samples'] as $sample) {
            foreach ($sample as $idx => $val) {
                $col = Coordinate::stringFromColumnIndex($idx + 1);
                if (is_int($val) || is_float($val)) {
                    $sheet->setCellValue($col.$rowNum, $val);
                    $sheet->getStyle($col.$rowNum)->getNumberFormat()->setFormatCode('#,##0');
                } else {
                    $sheet->setCellValueExplicit($col.$rowNum, (string) $val, DataType::TYPE_STRING);
                }
            }
            $rowNum++;
        }

        $this->styleHelper->autoFitColumns($sheet, count($def['headers']), 16);

        $guideSheet = $spreadsheet->createSheet();
        $guideSheet->setTitle('Petunjuk');
        $guideSheet->setCellValue('A1', 'PETUNJUK PENGISIAN TEMPLATE — '.$def['sheet_title']);
        $guideSheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $guideRow = 3;
        foreach ($def['notes'] as $note) {
            $guideSheet->setCellValueExplicit('A'.$guideRow, '• '.$note, DataType::TYPE_STRING);
            $guideRow++;
        }
        $guideSheet->getColumnDimension('A')->setWidth(100);
        $spreadsheet->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $def['filename'].'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
