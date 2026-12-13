<?php

namespace App\Services;

use App\Enums\DiplomeStatut;
use App\Models\Diplome;
use App\Models\Etablissement;
use App\Models\Etudiant;
use App\Models\Universite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class DiplomeScopeService
{
    public function diplomesFor(Request $request, string $context): Builder
    {
        return match ($context) {
            'agent_scolarite' => $this->agentScolariteQuery($request, false),
            'agent_scolarite_archives' => $this->agentScolariteQuery($request, true),
            'doyen' => $this->doyenQuery($request),
            'agent_presidence' => $this->agentPresidenceQuery($request),
            'president' => $this->presidentQuery($request),
            'etudiant' => $this->etudiantQuery($request),
            'supadmyn' => $this->supadmynQuery($request),
            default => abort(404),
        };
    }

    public function filteredDiplomesFor(Request $request, string $context): Builder
    {
        return $this->applyDiplomeFilters($this->diplomesFor($request, $context), $request);
    }

    public function etudiantsFor(Request $request, string $context): array
    {
        $diplomeQuery = $this->filteredDiplomesFor($request, $context);

        $structureRows = (clone $diplomeQuery)
            ->reorder()
            ->leftJoin('etablissements as export_etablissements', 'export_etablissements.id', '=', 'diplomes.etablissement_id')
            ->leftJoin('universites as export_universites', 'export_universites.id', '=', 'export_etablissements.universite_id')
            ->whereNotNull('diplomes.etudiant_id')
            ->select([
                'diplomes.etudiant_id',
                'export_etablissements.nom as etablissement_nom',
                'export_universites.nom as universite_nom',
            ])
            ->get();

        $studentIds = $structureRows->pluck('etudiant_id')->unique()->values();
        $structures = $structureRows
            ->groupBy('etudiant_id')
            ->map(fn ($rows) => [
                'etablissements' => $rows->pluck('etablissement_nom')->filter()->unique()->values()->implode(', '),
                'universites' => $rows->pluck('universite_nom')->filter()->unique()->values()->implode(', '),
            ])
            ->all();

        $query = Etudiant::query()
            ->with('user')
            ->when(
                $studentIds->isNotEmpty(),
                fn (Builder $query) => $query->whereIn('etudiants.id', $studentIds),
                fn (Builder $query) => $query->whereRaw('1 = 0')
            )
            ->leftJoin('users as export_users', 'export_users.id', '=', 'etudiants.user_id')
            ->select('etudiants.*')
            ->orderBy('export_users.firstname')
            ->orderBy('export_users.name')
            ->orderBy('etudiants.CNE');

        return [$query, $structures];
    }

    public function applyDiplomeFilters(Builder $query, Request $request): Builder
    {
        $statuses = $this->requestedStatuses($request);

        return $query
            ->when($statuses !== [], fn (Builder $query) => $query->whereIn('statut_actuel', $statuses))
            ->when($request->filled('annee'), fn (Builder $query) => $query->where('annee_obtention', $request->integer('annee')))
            ->when($request->filled('type_diplome'), fn (Builder $query) => $query->where('type_diplome', $request->string('type_diplome')->toString()))
            ->when($request->filled('mention'), fn (Builder $query) => $query->where('mention', $request->string('mention')->toString()))
            ->when($request->filled('specialite'), fn (Builder $query) => $query->where('specialite', 'like', '%'.$request->string('specialite')->toString().'%'))
            ->when($request->filled('numero_diplome'), fn (Builder $query) => $query->where('numero_diplome', 'like', '%'.$request->string('numero_diplome')->toString().'%'))
            ->when($request->filled('etablissement_id'), fn (Builder $query) => $query->where('diplomes.etablissement_id', $request->integer('etablissement_id')))
            ->when($request->boolean('without_history'), fn (Builder $query) => $query->doesntHave('historiqueStatuts'))
            ->when($request->boolean('late_correction'), function (Builder $query): void {
                $query->where('statut_actuel', DiplomeStatut::RENVOYE_CORRECTION->value)
                    ->where('diplomes.updated_at', '<', now()->subDays(15));
            })
            ->when($request->filled('transmis_president'), function (Builder $query) use ($request): void {
                $request->boolean('transmis_president')
                    ? $query->whereNotNull('transmis_par_president_at')
                    : $query->whereNull('transmis_par_president_at');
            });
    }

    public function requestedStatuses(Request $request): array
    {
        if ($request->filled('statuts')) {
            $statuts = $request->input('statuts');
            $statuts = is_array($statuts) ? $statuts : explode('|', (string) $statuts);

            return collect($statuts)
                ->map(fn ($statut) => trim((string) $statut))
                ->filter()
                ->values()
                ->all();
        }

        return $request->filled('statut')
            ? [$request->string('statut')->toString()]
            : [];
    }

    private function agentScolariteQuery(Request $request, bool $archives): Builder
    {
        abort_unless($request->user()?->role === 'agent_scolarite', 403);

        $etablissement = Etablissement::where('agent_scolarite_id', $request->user()->id)->first();
        $query = $this->baseQuery();

        if (! $etablissement) {
            return $this->emptyQuery($query);
        }

        $query->where('etablissement_id', $etablissement->id);

        return $archives
            ? $query->where('statut_actuel', DiplomeStatut::REMIS_ETUDIANT->value)
            : $query->whereIn('statut_actuel', DiplomeStatut::values([
                DiplomeStatut::IMPORTE,
                DiplomeStatut::RENVOYE_CORRECTION,
                DiplomeStatut::CORRIGE,
                DiplomeStatut::VERIFIE_ETABLISSEMENT,
                DiplomeStatut::ENVOYE_SCOLARITE,
                DiplomeStatut::PRET_RETRAIT,
            ]));
    }

    private function doyenQuery(Request $request): Builder
    {
        abort_unless($request->user()?->role === 'doyen', 403);

        $etablissement = Etablissement::where('doyen_id', $request->user()->id)->first();
        $query = $this->baseQuery();

        if (! $etablissement) {
            return $this->emptyQuery($query);
        }

        $visibleStatuses = [
            DiplomeStatut::ENVOYE_DOYEN->value,
            DiplomeStatut::SIGNE_DOYEN->value,
        ];

        if (in_array(DiplomeStatut::ENVOYE_PRESIDENCE->value, $this->requestedStatuses($request), true)) {
            $visibleStatuses[] = DiplomeStatut::ENVOYE_PRESIDENCE->value;
        }

        return $query
            ->where('etablissement_id', $etablissement->id)
            ->whereIn('statut_actuel', $visibleStatuses);
    }

    private function agentPresidenceQuery(Request $request): Builder
    {
        abort_unless($request->user()?->role === 'agent_presidence', 403);

        $universite = Universite::where('agent_presidence_id', $request->user()->id)->first();
        $query = $this->baseQuery();

        if (! $universite) {
            return $this->emptyQuery($query);
        }

        $etablissementId = $request->integer('etablissement_id') ?: null;
        if ($etablissementId) {
            abort_unless(
                Etablissement::where('universite_id', $universite->id)->whereKey($etablissementId)->exists(),
                403
            );
        }

        return $query
            ->whereHas('etablissement', fn (Builder $query) => $query->where('universite_id', $universite->id))
            ->when($etablissementId, fn (Builder $query) => $query->where('etablissement_id', $etablissementId))
            ->where(function (Builder $query): void {
                $query->whereIn('statut_actuel', [
                    DiplomeStatut::ENVOYE_PRESIDENCE->value,
                    DiplomeStatut::RECEPTIONNE_PRESIDENCE->value,
                ])->orWhere(function (Builder $query): void {
                    $query->where('statut_actuel', DiplomeStatut::SIGNE_PRESIDENT->value)
                        ->whereNotNull('transmis_par_president_at');
                });
            });
    }

    private function presidentQuery(Request $request): Builder
    {
        abort_unless($request->user()?->role === 'president', 403);

        $universite = Universite::where('president_id', $request->user()->id)->first();
        $query = $this->baseQuery();

        if (! $universite) {
            return $this->emptyQuery($query);
        }

        $etablissementId = $request->integer('etablissement_id') ?: null;
        if ($etablissementId) {
            abort_unless(
                Etablissement::where('universite_id', $universite->id)->whereKey($etablissementId)->exists(),
                403
            );
        }

        return $query
            ->whereHas('etablissement', fn (Builder $query) => $query->where('universite_id', $universite->id))
            ->when($etablissementId, fn (Builder $query) => $query->where('etablissement_id', $etablissementId))
            ->whereIn('statut_actuel', [
                DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT->value,
                DiplomeStatut::SIGNE_PRESIDENT->value,
            ])
            ->whereNull('transmis_par_president_at');
    }

    private function etudiantQuery(Request $request): Builder
    {
        abort_unless($request->user()?->role === 'etudiant', 403);

        $query = $this->baseQuery();
        $etudiant = $request->user()->etudiant;

        return $etudiant
            ? $query->where('etudiant_id', $etudiant->id)
            : $this->emptyQuery($query);
    }

    private function supadmynQuery(Request $request): Builder
    {
        abort_unless($request->user()?->role === 'supadmyn', 403);

        return $this->baseQuery();
    }

    private function baseQuery(): Builder
    {
        return Diplome::query()
            ->leftJoin('etudiants as diplome_etudiants', 'diplome_etudiants.id', '=', 'diplomes.etudiant_id')
            ->leftJoin('users as diplome_users', 'diplome_users.id', '=', 'diplome_etudiants.user_id')
            ->leftJoin('etablissements as diplome_etablissements', 'diplome_etablissements.id', '=', 'diplomes.etablissement_id')
            ->leftJoin('universites as diplome_universites', 'diplome_universites.id', '=', 'diplome_etablissements.universite_id')
            ->select([
                'diplomes.*',
                'diplome_users.firstname as etudiant_firstname',
                'diplome_users.name as etudiant_name',
            ])
            ->latest('diplomes.created_at');
    }

    private function emptyQuery(Builder $query): Builder
    {
        return $query->whereRaw('1 = 0');
    }
}
