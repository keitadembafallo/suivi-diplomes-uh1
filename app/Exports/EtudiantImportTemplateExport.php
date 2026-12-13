<?php

namespace App\Exports;

use App\Services\EtudiantImportService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class EtudiantImportTemplateExport implements FromArray, ShouldAutoSize, WithHeadings
{
    public function headings(): array
    {
        return EtudiantImportService::HEADINGS;
    }

    public function array(): array
    {
        return [[
            'Alami',
            'Sara',
            'sara.alami@example.com',
            '0600000000',
            'CNE123456',
            'AB123456',
            'Feminin',
            'Celibataire',
            'APO123456',
            '2004-06-02',
            'Maroc',
            'Marocaine',
            'Adresse exemple',
            'Genie logiciel',
            '',
            now()->toDateString(),
            'Licence 3',
        ]];
    }
}
