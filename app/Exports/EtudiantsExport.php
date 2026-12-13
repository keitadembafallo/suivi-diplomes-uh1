<?php

namespace App\Exports;

use App\Models\Etudiant;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class EtudiantsExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    public function __construct(
        private readonly Builder $query,
        private readonly array $structures = [],
    ) {
    }

    public function query(): Builder
    {
        return (clone $this->query)->with('user');
    }

    public function headings(): array
    {
        return [
            'ID etudiant',
            'Nom',
            'Prenom',
            'Email',
            'Telephone',
            'CNE',
            'CIN',
            'Sexe',
            'Situation familiale',
            'Code Apogee',
            'Date naissance',
            'Pays naissance',
            'Nationalite',
            'Adresse',
            'Filiere',
            'Date inscription',
            'Niveau actuel',
            'Etablissement',
            'Universite',
        ];
    }

    public function map($row): array
    {
        /** @var Etudiant $etudiant */
        $etudiant = $row;
        $structure = $this->structures[$etudiant->id] ?? [];

        return [
            $etudiant->id,
            $etudiant->user?->name,
            $etudiant->user?->firstname,
            $etudiant->user?->email,
            $etudiant->user?->num_telephone,
            $etudiant->CNE,
            $etudiant->CIN,
            $etudiant->sexe,
            $etudiant->situation_familiale,
            $etudiant->code_apogee,
            $etudiant->date_naissance,
            $etudiant->pays_naissance,
            $etudiant->nationalite,
            $etudiant->adresse,
            $etudiant->filiere,
            $etudiant->date_inscription,
            $etudiant->niveau_etude_actuel,
            $structure['etablissements'] ?? '',
            $structure['universites'] ?? '',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
