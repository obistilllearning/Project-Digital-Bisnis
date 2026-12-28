<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Export tabel laporan (data dari App\Reports\SalesReport::table()). */
class ReportExport implements FromArray, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithStyles, WithTitle
{
    /**
     * @param  array{title: string, headings: list<string>, rows: list<list<mixed>>, money: list<int>}  $table
     */
    public function __construct(protected array $table) {}

    public function array(): array
    {
        return $this->table['rows'];
    }

    public function headings(): array
    {
        return $this->table['headings'];
    }

    public function title(): string
    {
        return mb_substr($this->table['title'], 0, 31); // batas nama sheet Excel
    }

    public function columnFormats(): array
    {
        $formats = [];
        foreach ($this->table['money'] as $i) {
            $formats[Coordinate::stringFromColumnIndex($i + 1)] = '"Rp" #,##0';
        }

        return $formats;
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->freezePane('A2');

        return [1 => ['font' => ['bold' => true], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'DBEAFE']]]];
    }
}
