<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

final class ReportTablesExcelExport
{
    public function __construct(private readonly array $tables) {}

    public function spreadsheet(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;

        foreach (array_values($this->tables) as $index => $table) {
            $sheet = $index === 0 ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
            $this->fillSheet($sheet, $table);
        }

        return $spreadsheet;
    }

    private function fillSheet(Worksheet $sheet, array $table): void
    {
        $lastColumn = $this->columnName(count($table['columns']));
        $sheet->setTitle(substr(preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/', '', $table['sheetName']) ?: 'Report', 0, 31));
        $sheet->mergeCells('A1:'.$lastColumn.'1');
        $sheet->setCellValue('A1', $table['title']);
        $sheet->mergeCells('A2:'.$lastColumn.'2');
        $sheet->setCellValue('A2', 'Periode '.$table['periodLabel'].' · '.$table['filterSummary']);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A2')->getFont()->setSize(10);
        $sheet->fromArray([array_column($table['columns'], 'label')], null, 'A4');

        $nextRow = 5;
        if ($table['emptyMessage'] !== null && $table['rows'] === []) {
            $emptyRow = $nextRow++;
            $sheet->mergeCells('A'.$emptyRow.':'.$lastColumn.$emptyRow);
            $sheet->setCellValue('A'.$emptyRow, $table['emptyMessage']);
        } else {
            foreach ($table['rows'] as $row) {
                $sheet->fromArray([$row], null, 'A'.$nextRow);
                $nextRow++;
            }
        }

        $totalRow = $nextRow;
        $sheet->mergeCells('A'.$totalRow.':'.$this->columnName($table['totalLabelSpan']).$totalRow);
        $sheet->setCellValue('A'.$totalRow, $table['totalLabel']);
        if ($table['totalValues'] !== []) {
            $startColumn = $table['totalLabelSpan'] + 1;
            $sheet->fromArray([$table['totalValues']], null, $this->columnName($startColumn).$totalRow);
        }

        $sheet->getStyle('A4:'.$lastColumn.'4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);
        $sheet->getStyle('A4:'.$lastColumn.$totalRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('A'.$totalRow.':'.$lastColumn.$totalRow)->getFont()->setBold(true);
        $sheet->getStyle('A'.$totalRow.':'.$lastColumn.$totalRow)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setRGB('E2E8F0');

        foreach ($table['columns'] as $index => $column) {
            $columnName = $this->columnName($index + 1);
            $format = match ($column['format']) {
                'currency', 'integer' => '#,##0',
                'percentage' => '0.0%',
                default => null,
            };
            if ($format !== null) {
                $sheet->getStyle($columnName.'5:'.$columnName.$totalRow)->getNumberFormat()->setFormatCode($format);
                $sheet->getStyle($columnName.'5:'.$columnName.$totalRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            }
            $sheet->getColumnDimension($columnName)->setAutoSize(true);
        }

        $sheet->getRowDimension(4)->setRowHeight(32);
        $sheet->freezePane('A5');
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
    }

    private function columnName(int $number): string
    {
        $name = '';
        while ($number > 0) {
            $number--;
            $name = chr($number % 26 + 65).$name;
            $number = intdiv($number, 26);
        }

        return $name;
    }
}
