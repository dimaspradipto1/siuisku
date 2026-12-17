<?php

namespace App\Imports;

use App\Services\InsentifPanitiaExcelService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class InsentifPanitiaImport implements ToCollection, WithHeadingRow
{
    public int $imported = 0;

    public int $deductedCount = 0;

    public int $totalDeducted = 0;

    /** @var array<int, string> */
    public array $errors = [];

    public function __construct(
        private readonly ?int $createdBy = null,
    ) {}

    public function collection(Collection $rows): void
    {
        $res = app(InsentifPanitiaExcelService::class)->importRows($rows, $this->createdBy);
        $this->imported = $res['imported'];
        $this->deductedCount = $res['deductedCount'];
        $this->totalDeducted = $res['totalDeducted'];
        $this->errors = $res['errors'];
    }
}
