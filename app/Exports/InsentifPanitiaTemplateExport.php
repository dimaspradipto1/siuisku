<?php

namespace App\Exports;

use App\Services\InsentifPanitiaExcelService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class InsentifPanitiaTemplateExport implements FromArray, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    public function title(): string
    {
        return 'Insentif Panitia';
    }

    public function headings(): array
    {
        return InsentifPanitiaExcelService::headings();
    }

    public function array(): array
    {
        return InsentifPanitiaExcelService::sampleRows();
    }

    public function styles(Worksheet $sheet): array
    {
        InsentifPanitiaExcelService::applyTemplateStyles($sheet);

        return [];
    }
}
