<?php

namespace App\Services\Export;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ExcelStyleHelper
{
    public const string COLOR_OBSIDIAN = '18181B';

    public const string COLOR_EMERALD = '059669';

    public const string COLOR_EMERALD_SOFT = 'ECFDF5';

    public const string COLOR_ZINC_BORDER = 'E4E4E7';

    public const string COLOR_ZINC_ZEBRA = 'FAFAFA';

    public const string COLOR_ZINC_MUTED = '71717A';

    public const string FORMAT_RUPIAH = '"Rp "#,##0;-"Rp "#,##0;"Rp "0';

    public const string FORMAT_NUMBER = '#,##0';

    public const string FORMAT_PERCENT = '0.00"%"';

    /**
     * Mitigasi CSV / Excel Formula Injection untuk teks bebas.
     */
    public function sanitizeFormula(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    public function styleReportBanner(Worksheet $sheet, string $title, string $subtitle, int $colCount): void
    {
        $lastCol = Coordinate::stringFromColumnIndex(max(1, $colCount));

        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', 'KOPERASI JASA BERKAH SACIBA — '.strtoupper($title));
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => self::COLOR_OBSIDIAN]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', $subtitle);
        $sheet->getStyle("A2:{$lastCol}2")->applyFromArray([
            'font' => ['size' => 9.5, 'color' => ['rgb' => self::COLOR_ZINC_MUTED]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders' => [
                'bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::COLOR_EMERALD]],
            ],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(18);
    }

    public function styleTableHeader(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_OBSIDIAN]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'horizontal' => Alignment::HORIZONTAL_CENTER, 'wrapText' => true],
            'borders' => [
                'bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::COLOR_EMERALD]],
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '27272A']],
            ],
        ]);
    }

    public function styleDataTable(Worksheet $sheet, string $range, int $startRow, int $endRow, int $colCount): void
    {
        if ($endRow < $startRow) {
            return;
        }

        $sheet->getStyle($range)->applyFromArray([
            'font' => ['size' => 9.5, 'color' => ['rgb' => self::COLOR_OBSIDIAN]],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_ZINC_BORDER]],
            ],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $lastCol = Coordinate::stringFromColumnIndex($colCount);
        for ($row = $startRow; $row <= $endRow; $row++) {
            if (($row - $startRow) % 2 === 1) {
                $sheet->getStyle("A{$row}:{$lastCol}{$row}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB(self::COLOR_ZINC_ZEBRA);
            }
        }
    }

    public function styleTotalRow(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => self::COLOR_OBSIDIAN]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_EMERALD_SOFT]],
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::COLOR_EMERALD]],
                'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => self::COLOR_OBSIDIAN]],
            ],
        ]);
    }

    public function autoFitColumns(Worksheet $sheet, int $colCount, int $minWidth = 12, int $maxWidth = 42): void
    {
        for ($col = 1; $col <= $colCount; $col++) {
            $letter = Coordinate::stringFromColumnIndex($col);
            $sheet->getColumnDimension($letter)->setAutoSize(true);
        }
        $sheet->calculateColumnWidths();
        for ($col = 1; $col <= $colCount; $col++) {
            $letter = Coordinate::stringFromColumnIndex($col);
            $dim = $sheet->getColumnDimension($letter);
            $width = $dim->getWidth();
            $dim->setAutoSize(false);
            $dim->setWidth(max($minWidth, min($maxWidth, $width > 0 ? $width + 2 : $minWidth)));
        }
    }

    public function configureLandscapePrint(Worksheet $sheet): void
    {
        $pageSetup = $sheet->getPageSetup();
        $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
        $pageSetup->setFitToWidth(1);
        $pageSetup->setFitToHeight(0);
    }
}
