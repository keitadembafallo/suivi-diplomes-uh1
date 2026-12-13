<?php

namespace App\Exports;

use App\Models\Diplome;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DiplomesExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    public function __construct(private readonly Builder $query)
    {
    }

    public function query(): Builder
    {
        return (clone $this->query)->with(['etudiant.user', 'etablissement.universite']);
    }

    public function headings(): array
    {
        return [
            'ID diplome',
            'Etudiant',
            'Email etudiant',
            'CNE',
            'CIN',
            'Etablissement',
            'Universite',
            'Type diplome',
            'Annee obtention',
            'Specialite',
            'Mention',
            'Moyenne generale',
            'Numero diplome',
            'Date delivrance',
            'Lieu retrait',
            'Code verification',
            'Statut actuel',
            'Transmis president le',
            'Cree le',
            'Mis a jour le',
        ];
    }

    public function map($row): array
    {
        /** @var Diplome $diplome */
        $diplome = $row;
        $etudiant = $diplome->etudiant;
        $user = $etudiant?->user;
        $studentName = trim(($user?->firstname ?? '').' '.($user?->name ?? ''));

        return [
            $diplome->id,
            $studentName !== '' ? $studentName : $diplome->identite_etudiant,
            $user?->email,
            $etudiant?->CNE,
            $etudiant?->CIN,
            $diplome->etablissement?->nom,
            $diplome->etablissement?->universite?->nom,
            $diplome->type_diplome,
            $diplome->annee_obtention,
            $diplome->specialite,
            $diplome->mention,
            $diplome->moyenne_generale,
            $diplome->numero_diplome,
            $diplome->date_delivrance?->format('Y-m-d'),
            $diplome->lieu_retrait,
            $diplome->code_verification,
            $diplome->statut_actuel?->value ?? $diplome->statut_actuel,
            $diplome->transmis_par_president_at?->format('Y-m-d H:i'),
            $diplome->created_at?->format('Y-m-d H:i'),
            $diplome->updated_at?->format('Y-m-d H:i'),
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
