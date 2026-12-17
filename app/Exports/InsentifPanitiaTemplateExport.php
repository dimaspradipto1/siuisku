<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class InsentifPanitiaTemplateExport implements FromArray, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    public function title(): string
    {
        return 'Insentif Panitia';
    }

    public function headings(): array
    {
        return [
            'Nama Pegawai / NUP',
            'Nama Kegiatan / Panitia',
            'Jabatan Panitia',
            'Tanggal Pencairan (YYYY-MM-DD)',
            'Nominal Bruto',
            'Potong Pinjaman (%)',
            'Status (dicairkan/draft)',
            'Catatan',
        ];
    }

    public function array(): array
    {
        return [
            [
                'Muhammad Ropianto',
                'Panitia Wisuda XV',
                'Koordinator LPTI',
                now('Asia/Jakarta')->toDateString(),
                1500000,
                50,
                'dicairkan',
                'SK Panitia No. 01/UIS/2026',
            ],
            [
                'Dimas Pradipto',
                'Panitia PMB 2026',
                'Anggota',
                now('Asia/Jakarta')->toDateString(),
                1000000,
                50,
                'draft',
                'Menunggu pencairan',
            ],
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->getStyle('A1:H1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['argb' => 'FFFFFFFF'],
                'size' => 11,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF1D3A8A'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FFCBD5E1'],
                ],
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);

        $sheet->getStyle('A2:H3')->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FFE2E8F0'],
                ],
            ],
        ]);
        $sheet->getStyle('E2:E3')->getNumberFormat()->setFormatCode('#,##0');

        return [];
    }
}
