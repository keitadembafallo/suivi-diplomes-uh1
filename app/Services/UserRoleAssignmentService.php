<?php

namespace App\Services;

use App\Models\Etablissement;
use App\Models\Etudiant;
use App\Models\Universite;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserRoleAssignmentService
{
    public function validateRoleData(Request $request, string $role, ?User $user = null): array
    {
        return match ($role) {
            'etudiant' => [
                'role' => $role,
                'data' => $request->validate($this->etudiantRules($user)),
            ],
            'doyen', 'agent_scolarite' => [
                'role' => $role,
                'data' => $request->validate([
                    'etablissement_id' => ['required', 'exists:etablissements,id'],
                ]),
            ],
            'president', 'agent_presidence' => [
                'role' => $role,
                'data' => $request->validate([
                    'universite_id' => ['required', 'exists:universites,id'],
                ]),
            ],
            default => ['role' => $role, 'data' => []],
        };
    }

    public function saveRoleData(User $user, array $roleData): void
    {
        match ($roleData['role']) {
            'etudiant' => Etudiant::updateOrCreate(
                ['user_id' => $user->id],
                $roleData['data'] + ['user_id' => $user->id]
            ),
            'doyen', 'agent_scolarite' => $this->assignEtablissement($user, $roleData['data']['etablissement_id']),
            'president', 'agent_presidence' => $this->assignUniversite($user, $roleData['data']['universite_id']),
            default => null,
        };
    }

    public function clearRoleData(User $user, string $role): void
    {
        if ($role === 'etudiant') {
            $user->etudiant()->delete();
        }

        $etablissementColumn = $this->etablissementAssignmentColumn($role);
        if ($etablissementColumn) {
            Etablissement::where($etablissementColumn, $user->id)->update([$etablissementColumn => null]);
        }

        $universiteColumn = $this->universiteAssignmentColumn($role);
        if ($universiteColumn) {
            Universite::where($universiteColumn, $user->id)->update([$universiteColumn => null]);
        }
    }

    public function assignEtablissement(User $user, int $etablissementId): void
    {
        $column = $this->etablissementAssignmentColumn($user->role);

        if (! $column) {
            return;
        }

        Etablissement::where($column, $user->id)->update([$column => null]);
        Etablissement::whereKey($etablissementId)->update([$column => $user->id]);
    }

    public function assignUniversite(User $user, int $universiteId): void
    {
        $column = $this->universiteAssignmentColumn($user->role);

        if (! $column) {
            return;
        }

        Universite::where($column, $user->id)->update([$column => null]);
        Universite::whereKey($universiteId)->update([$column => $user->id]);
    }

    public function assignedEtablissement(User $user): ?Etablissement
    {
        $column = $this->etablissementAssignmentColumn($user->role);

        return $column
            ? Etablissement::where($column, $user->id)->first()
            : null;
    }

    public function assignedUniversite(User $user): ?Universite
    {
        $column = $this->universiteAssignmentColumn($user->role);

        return $column
            ? Universite::where($column, $user->id)->first()
            : null;
    }

    public function updateProfileData(Request $request, User $user): void
    {
        $roleData = $this->validateRoleData($request, $user->role, $user);

        DB::transaction(function () use ($user, $roleData): void {
            $this->saveRoleData($user, $roleData);
        });
    }

    private function etudiantRules(?User $user): array
    {
        return [
            'CNE' => ['required', 'string', 'max:255', Rule::unique('etudiants', 'CNE')->ignore($user?->etudiant?->id)],
            'CIN' => ['required', 'string', 'max:255', Rule::unique('etudiants', 'CIN')->ignore($user?->etudiant?->id)],
            'sexe' => ['required', Rule::in(['Masculin', 'Feminin'])],
            'situation_familiale' => ['nullable', 'string', 'max:255'],
            'code_apogee' => ['required', 'string', 'max:255', Rule::unique('etudiants', 'code_apogee')->ignore($user?->etudiant?->id)],
            'date_naissance' => ['required', 'date'],
            'pays_naissance' => ['required', 'string', 'max:255'],
            'nationalite' => ['required', 'string', 'max:255'],
            'adresse' => ['required', 'string'],
            'filiere' => ['required', 'string', 'max:255'],
            'photo' => ['nullable', 'string', 'max:255'],
            'date_inscription' => ['required', 'date'],
            'niveau_etude_actuel' => ['required', 'string', 'max:255'],
        ];
    }

    private function etablissementAssignmentColumn(string $role): ?string
    {
        return match ($role) {
            'doyen' => 'doyen_id',
            'agent_scolarite' => 'agent_scolarite_id',
            default => null,
        };
    }

    private function universiteAssignmentColumn(string $role): ?string
    {
        return match ($role) {
            'president' => 'president_id',
            'agent_presidence' => 'agent_presidence_id',
            default => null,
        };
    }
}
