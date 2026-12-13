<?php

namespace App\Http\Controllers;

use App\Enums\DiplomeStatut;
use App\Models\Diplome;
use App\Services\DiplomeScopeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class DiplomeDataTableController extends Controller
{
    public function __construct(private readonly DiplomeScopeService $diplomeScope)
    {
    }

    public function __invoke(Request $request, string $context): JsonResponse
    {
        $query = $this->diplomeScope->filteredDiplomesFor($request, $context);

        return DataTables::eloquent($query)
            ->addColumn('etudiant_display', fn (Diplome $diplome) => view('diplomes.partials.datatable-etudiant-cell', [
                'diplome' => $diplome,
                'etudiantDisplayName' => $this->etudiantDisplayName($diplome),
            ])->render())
            ->addColumn('diplome_display', fn (Diplome $diplome) => view('diplomes.partials.datatable-diplome-cell', [
                'diplome' => $diplome,
            ])->render())
            ->editColumn('statut_actuel', fn (Diplome $diplome) => view('diplomes.partials.datatable-status-cell', [
                'diplome' => $diplome,
            ])->render())
            ->addColumn('actions', fn (Diplome $diplome) => view('diplomes.partials.datatable-actions', [
                'diplome' => $diplome,
                'context' => $context,
            ])->render())
            ->filterColumn('etudiant_display', function (Builder $query, string $keyword): void {
                $query->where(function (Builder $query) use ($keyword): void {
                    $query->where('diplomes.identite_etudiant', 'like', "%{$keyword}%")
                        ->orWhere('diplome_users.firstname', 'like', "%{$keyword}%")
                        ->orWhere('diplome_users.name', 'like', "%{$keyword}%");
                });
            })
            ->filterColumn('diplome_display', function (Builder $query, string $keyword): void {
                $query->where(function (Builder $query) use ($keyword): void {
                    $query->where('type_diplome', 'like', "%{$keyword}%")
                        ->orWhere('annee_obtention', 'like', "%{$keyword}%")
                        ->orWhere('specialite', 'like', "%{$keyword}%");
                });
            })
            ->orderColumn('etudiant_display', function (Builder $query, string $order): void {
                $direction = strtolower($order) === 'desc' ? 'desc' : 'asc';

                $query->reorder()
                    ->orderByRaw($this->etudiantDisplayNameOrderExpression($query).' '.$direction)
                    ->orderBy('diplomes.id', $direction);
            })
            ->orderColumn('diplome_display', function (Builder $query, string $order): void {
                $direction = strtolower($order) === 'desc' ? 'desc' : 'asc';

                $query->reorder()
                    ->orderBy('type_diplome', $direction)
                    ->orderBy('annee_obtention', $direction);
            })
            ->orderColumn('statut_actuel', function (Builder $query, string $order): void {
                $direction = strtolower($order) === 'desc' ? 'desc' : 'asc';
                [$expression, $bindings] = $this->statutWorkflowOrderExpression();

                $query->reorder()
                    ->orderByRaw($expression.' '.$direction, $bindings)
                    ->orderByDesc('diplomes.created_at')
                    ->orderByDesc('diplomes.id');
            })
            ->orderColumn('annee_obtention', function (Builder $query, string $order): void {
                $direction = strtolower($order) === 'desc' ? 'desc' : 'asc';

                $query->reorder()
                    ->orderBy('annee_obtention', $direction)
                    ->orderBy('diplomes.id', $direction);
            })
            ->rawColumns(['etudiant_display', 'diplome_display', 'statut_actuel', 'actions'])
            ->toJson();
    }

    private function etudiantDisplayName(Diplome $diplome): string
    {
        $currentName = trim(($diplome->getAttribute('etudiant_firstname') ?? '').' '.($diplome->getAttribute('etudiant_name') ?? ''));

        return $currentName !== '' ? $currentName : $diplome->identite_etudiant;
    }

    private function etudiantDisplayNameOrderExpression(Builder $query): string
    {
        if ($query->getModel()->getConnection()->getDriverName() === 'sqlite') {
            return "COALESCE(NULLIF(TRIM(COALESCE(diplome_users.firstname, '') || ' ' || COALESCE(diplome_users.name, '')), ''), diplomes.identite_etudiant)";
        }

        return "COALESCE(NULLIF(TRIM(CONCAT(COALESCE(diplome_users.firstname, ''), ' ', COALESCE(diplome_users.name, ''))), ''), diplomes.identite_etudiant)";
    }

    private function statutWorkflowOrderExpression(): array
    {
        $bindings = DiplomeStatut::values();
        $cases = [];

        foreach ($bindings as $index => $statut) {
            $cases[] = 'WHEN ? THEN '.($index + 1);
        }

        return ['CASE diplomes.statut_actuel '.implode(' ', $cases).' ELSE 999 END', $bindings];
    }
}
