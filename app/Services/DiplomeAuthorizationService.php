<?php

namespace App\Services;

use App\Models\Diplome;
use App\Models\Etablissement;
use App\Models\Universite;
use Illuminate\Http\Request;

class DiplomeAuthorizationService
{
    public function canView(Request $request, Diplome $diplome): bool
    {
        return match ($request->user()->role) {
            'agent_scolarite' => $this->belongsToAgentScolarite($request, $diplome),
            'doyen' => $this->belongsToDoyen($request, $diplome),
            'agent_presidence' => $this->belongsToAgentPresidence($request, $diplome),
            'president' => $this->belongsToPresident($request, $diplome),
            'etudiant' => $request->user()->etudiant?->id === $diplome->etudiant_id,
            'supadmyn' => true,
            default => false,
        };
    }

    public function diplomeListUrl(Request $request, Diplome $diplome): string
    {
        return match ($request->user()->role) {
            'agent_scolarite' => route('role.agent-scolarite.gestion'),
            'doyen' => route('role.doyen.gestion'),
            'agent_presidence' => route('role.agent-presidence.gestion.etablissement', $diplome->etablissement_id),
            'president' => route('role.president.gestion.etablissement', $diplome->etablissement_id),
            'etudiant' => route('role.etudiant'),
            'supadmyn' => route('admin.diplomes.index'),
            default => route('dashboard'),
        };
    }

    public function belongsToAgentScolarite(Request $request, Diplome $diplome): bool
    {
        return Etablissement::where('agent_scolarite_id', $request->user()->id)
            ->where('id', $diplome->etablissement_id)
            ->exists();
    }

    public function belongsToDoyen(Request $request, Diplome $diplome): bool
    {
        return Etablissement::where('doyen_id', $request->user()->id)
            ->where('id', $diplome->etablissement_id)
            ->exists();
    }

    public function belongsToAgentPresidence(Request $request, Diplome $diplome): bool
    {
        return Universite::where('agent_presidence_id', $request->user()->id)
            ->whereHas('etablissements', fn ($query) => $query->where('id', $diplome->etablissement_id))
            ->exists();
    }

    public function belongsToPresident(Request $request, Diplome $diplome): bool
    {
        return Universite::where('president_id', $request->user()->id)
            ->whereHas('etablissements', fn ($query) => $query->where('id', $diplome->etablissement_id))
            ->exists();
    }

    public function canManageAgentPresidenceEtablissement(Request $request, Etablissement $etablissement): bool
    {
        return Universite::where('agent_presidence_id', $request->user()->id)
            ->whereHas('etablissements', fn ($query) => $query->whereKey($etablissement->id))
            ->exists();
    }

    public function canManagePresidentEtablissement(Request $request, Etablissement $etablissement): bool
    {
        return Universite::where('president_id', $request->user()->id)
            ->whereHas('etablissements', fn ($query) => $query->whereKey($etablissement->id))
            ->exists();
    }
}
