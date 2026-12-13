<?php

namespace App\Exports;

use App\Services\DiplomeImportService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class DiplomeImportTemplateExport implements FromArray, ShouldAutoSize, WithHeadings
{
    public function headings(): array
    {
        return DiplomeImportService::HEADINGS;
    }

    public function array(): array
    {
        return [[
            'APO123456',
            '1',
            'Licence',
            now()->year,
            'DIP-202XX-001',
            '14.75',
            'Genie logiciel',
            now()->toDateString(),
            'Service scolarite',
            '',
        ]];
    }
}
