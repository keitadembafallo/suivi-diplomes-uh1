<?php

namespace App\Http\Controllers;

use App\Models\Diplome;
use App\Models\Etablissement;
use App\Services\DashboardStatsService;
use App\Services\DiplomeAuthorizationService;
use App\Services\DiplomeWorkflowService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DiplomeWorkflowController extends Controller
{
    public function __construct(
        private readonly DashboardStatsService $dashboardStats,
        private readonly DiplomeAuthorizationService $authorization,
        private readonly DiplomeWorkflowService $workflow,
    ) {
    }

    public function agentScolarite(Request $request): View
    {
        return view('roles.agent-scolarite', $this->dashboardStats->agentScolariteDashboardData($request));
    }

    public function agentScolariteGestion(Request $request): View
    {
        return view('roles.agent-scolarite-gestion', [
            'etablissement' => $this->dashboardStats->agentScolariteEtablissement($request),
        ]);
    }

    public function doyen(Request $request): View
    {
        return view('roles.doyen', $this->dashboardStats->doyenDashboardData($request));
    }

    public function doyenGestion(Request $request): View
    {
        return view('roles.doyen-gestion', [
            'etablissement' => $this->dashboardStats->doyenEtablissement($request),
        ]);
    }

    public function agentPresidence(Request $request): View
    {
        return view('roles.agent-presidence', $this->dashboardStats->agentPresidenceDashboardData($request));
    }

    public function agentPresidenceGestion(Request $request): View
    {
        $universite = $this->dashboardStats->agentPresidenceUniversite($request);

        return view('roles.agent-presidence-gestion', [
            'universite' => $universite,
            'etablissements' => $this->dashboardStats->etablissementCards($universite),
        ]);
    }

    public function agentPresidenceGestionEtablissement(Request $request, Etablissement $etablissement): View
    {
        abort_unless($this->authorization->canManageAgentPresidenceEtablissement($request, $etablissement), 403);

        return view('roles.agent-presidence-gestion-etablissement', [
            'universite' => $this->dashboardStats->agentPresidenceUniversite($request),
            'etablissement' => $etablissement,
        ]);
    }

    public function president(Request $request): View
    {
        return view('roles.president', $this->dashboardStats->presidentDashboardData($request));
    }

    public function presidentGestion(Request $request): View
    {
        abort_unless($request->user()->role === 'president', 403);

        $universite = $this->dashboardStats->presidentUniversite($request);

        return view('roles.president-gestion', [
            'universite' => $universite,
            'etablissements' => $this->dashboardStats->etablissementCards($universite),
        ]);
    }

    public function presidentGestionEtablissement(Request $request, Etablissement $etablissement): View
    {
        abort_unless($this->authorization->canManagePresidentEtablissement($request, $etablissement), 403);

        return view('roles.president-gestion-etablissement', [
            'universite' => $this->dashboardStats->presidentUniversite($request),
            'etablissement' => $etablissement,
        ]);
    }

    public function etudiant(Request $request): View
    {
        $etudiant = $request->user()->etudiant;

        return view('roles.etudiant', [
            'diplomes' => $etudiant
                ? Diplome::with(['etablissement.universite', 'etudiant.user', 'historiqueStatuts.acteur'])
                    ->where('etudiant_id', $etudiant->id)
                    ->latest()
                    ->get()
                : collect(),
        ]);
    }

    public function supadmyn(Request $request): View
    {
        return view('roles.supadmyn', $this->dashboardStats->supadmynDashboardData($request));
    }

    public function show(Request $request, Diplome $diplome): View
    {
        abort_unless($this->authorization->canView($request, $diplome), 403);

        return view('diplomes.show', [
            'diplome' => $diplome->load(['etudiant.user', 'etablissement.universite', 'historiqueStatuts.acteur']),
            'diplomeListUrl' => $this->authorization->diplomeListUrl($request, $diplome),
        ]);
    }

    public function showEtudiant(Request $request, Diplome $diplome): View
    {
        abort_unless($this->authorization->canView($request, $diplome), 403);
        abort_unless($diplome->etudiant, 404);

        return view('diplomes.etudiant', [
            'diplome' => $diplome->load(['etudiant.user', 'etablissement.universite']),
            'etudiant' => $diplome->etudiant,
            'diplomeListUrl' => $this->authorization->diplomeListUrl($request, $diplome),
        ]);
    }

    public function transition(Request $request, Diplome $diplome): RedirectResponse|JsonResponse
    {
        $action = $request->string('action')->toString();
        $transition = $this->workflow->transitionFor($request, $diplome, $action);

        if (($transition['requires_motif'] ?? false) && ! $request->filled('motif_rejet')) {
            throw ValidationException::withMessages([
                'motif_rejet' => 'Le motif de rejet est obligatoire pour un renvoi pour correction.',
            ]);
        }

        $this->workflow->transition($request, $diplome, $action);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Transition enregistree.',
                'statut' => $diplome->fresh()->statut_actuel->value,
            ]);
        }

        if ($returnUrl = $this->safeReturnUrl($request)) {
            return redirect()->to($returnUrl)->with('status', 'Transition enregistree.');
        }

        return back()->with('status', 'Transition enregistree.');
    }

    private function safeReturnUrl(Request $request): ?string
    {
        $returnUrl = trim((string) $request->input('return_url', ''));

        if ($returnUrl === '') {
            return null;
        }

        if (str_starts_with($returnUrl, '/') && ! str_starts_with($returnUrl, '//')) {
            return $returnUrl;
        }

        $host = parse_url($returnUrl, PHP_URL_HOST);
        if ($host !== null && $host === $request->getHost()) {
            $path = parse_url($returnUrl, PHP_URL_PATH) ?: '/';
            $query = parse_url($returnUrl, PHP_URL_QUERY);

            return $path.($query ? '?'.$query : '');
        }

        return null;
    }
}
