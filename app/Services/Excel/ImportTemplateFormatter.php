<?php

namespace App\Services\Excel;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

final class ImportTemplateFormatter
{
    /**
     * @param list<array{0:string,1:string}> $instructions
     */
    public static function addGuideSheet(Spreadsheet $spreadsheet, array $instructions): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Panduan');
        $sheet->setCellValue('A1', 'Panduan Pengisian Template');
        $sheet->mergeCells('A1:B1');
        $sheet->fromArray(
            array_merge([['Ketentuan', 'Contoh / Keterangan']], $instructions),
            null,
            'A3',
        );
        $lastRow = 3 + \count($instructions);

        $sheet->getStyle('A1:B1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF'], 'size' => 14],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A8A']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);
        $sheet->getStyle('A3:B3')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A8A']],
        ]);
        $sheet->getStyle("A3:B{$lastRow}")->applyFromArray([
            'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FFD1D5DB'],
                ],
            ],
        ]);
        $sheet->getColumnDimension('A')->setWidth(30);
        $sheet->getColumnDimension('B')->setWidth(100);
        $sheet->freezePane('A4');
        $spreadsheet->setActiveSheetIndex(0);
    }

    public static function styleDataSheet(Worksheet $sheet): void
    {
        $lastColumn = $sheet->getHighestColumn();
        $lastColumnIndex = Coordinate::columnIndexFromString($lastColumn);
        $headerRange = "A1:{$lastColumn}1";

        $sheet->freezePane('A2');
        $sheet->setAutoFilter($headerRange);
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A8A']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FFD1D5DB'],
                ],
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(32);

        for ($column = 1; $column <= $lastColumnIndex; $column++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($column))->setAutoSize(true);
        }
    }
}
