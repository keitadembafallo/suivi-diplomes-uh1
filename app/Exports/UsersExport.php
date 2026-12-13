<?php

namespace App\Exports;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class UsersExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    public function __construct(private readonly Builder $query)
    {
    }

    public function query(): Builder
    {
        return (clone $this->query)
            ->with('etudiant')
            ->orderBy('users.firstname')
            ->orderBy('users.name')
            ->orderBy('users.email');
    }

    public function headings(): array
    {
        return [
            'ID utilisateur',
            'Nom',
            'Prenom',
            'Email',
            'Telephone',
            'Role',
            'Statut du compte',
            'Filiere',
            'Code Apogee',
            'CNE',
            'CIN',
            'Date creation',
        ];
    }

    public function map($row): array
    {
        /** @var User $user */
        $user = $row;
        $etudiant = $user->etudiant;

        return [
            $user->id,
            $user->name,
            $user->firstname,
            $user->email,
            $user->num_telephone,
            str_replace('_', ' ', $user->role),
            $user->statut_compte ? 'Actif' : 'Inactif',
            $etudiant?->filiere,
            $etudiant?->code_apogee,
            $etudiant?->CNE,
            $etudiant?->CIN,
            $user->created_at?->format('Y-m-d H:i'),
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
