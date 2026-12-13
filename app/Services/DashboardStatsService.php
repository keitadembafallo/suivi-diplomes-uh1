<?php

namespace App\Services;

use App\Enums\DiplomeStatut;
use App\Models\Diplome;
use App\Models\Etablissement;
use App\Models\Universite;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardStatsService
{
    private const SOFT_CHART_COLORS = [
        '#5f75b8',
        '#68a9c9',
        '#d2a14a',
        '#6fa47d',
        '#c96a62',
        '#8a93a6',
        '#9bb7d4',
        '#7d6aa8',
        '#5fa98f',
        '#4d5568',
    ];

    public function agentScolariteDashboardData(Request $request): array
    {
        $etablissement = $this->agentScolariteEtablissement($request);
        $query = $etablissement
            ? Diplome::where('etablissement_id', $etablissement->id)
            : Diplome::whereRaw('1 = 0');

        return [
            'etablissement' => $etablissement,
            'dashboardContext' => $this->dashboardContext(
                'Espace agent scolarite',
                $etablissement?->nom ?? 'Aucun etablissement rattache',
                'Priorisez les diplomes a verifier, les corrections et les retraits a finaliser.',
                'Ouvrir la gestion',
                route('role.agent-scolarite.gestion'),
                'Agent scolarite'
            ),
            'priorityItems' => $this->agentScolaritePriorities($query),
            'quickActions' => $this->roleQuickActions('agent_scolarite'),
            'statistics' => $this->agentScolariteStatistics($etablissement),
            'chartData' => $this->statusChartData(clone $query),
            'mentionChartData' => $this->mentionChartData(clone $query),
            'filiereAverageChartData' => $this->averageByFiliereChartData(clone $query),
            'yearlyChartData' => $this->yearlyDiplomeChartData(clone $query),
        ];
    }

    public function doyenDashboardData(Request $request): array
    {
        $etablissement = $this->doyenEtablissement($request);
        $query = $etablissement
            ? Diplome::where('etablissement_id', $etablissement->id)
            : Diplome::whereRaw('1 = 0');

        return [
            'etablissement' => $etablissement,
            'dashboardContext' => $this->dashboardContext(
                'Espace doyen',
                $etablissement?->nom ?? 'Aucun etablissement rattache',
                'Concentrez-vous sur les diplomes a signer et ceux a transmettre a la presidence.',
                'Ouvrir la gestion',
                route('role.doyen.gestion'),
                'Doyen / Directeur'
            ),
            'priorityItems' => $this->doyenPriorities($query),
            'quickActions' => $this->roleQuickActions('doyen'),
            'statistics' => $this->doyenStatistics($etablissement),
            'chartData' => $this->statusChartData(clone $query),
            'mentionChartData' => $this->mentionChartData(clone $query),
            'filiereAverageChartData' => $this->averageByFiliereChartData(clone $query),
            'yearlyChartData' => $this->yearlyDiplomeChartData(clone $query),
        ];
    }

    public function agentPresidenceDashboardData(Request $request): array
    {
        $universite = $this->agentPresidenceUniversite($request);
        $etablissements = $universite
            ? Etablissement::where('universite_id', $universite->id)->orderBy('nom')->get()
            : collect();
        $query = $universite
            ? $this->universityDiplomeQuery($universite)
            : Diplome::whereRaw('1 = 0');

        return [
            'universite' => $universite,
            'etablissements' => $etablissements,
            'dashboardContext' => $this->dashboardContext(
                'Espace agent presidence',
                $universite?->nom ?? 'Aucune universite rattachee',
                'Suivez les dossiers entrant a la presidence et les diplomes a renvoyer aux etablissements.',
                'Choisir un etablissement',
                route('role.agent-presidence.gestion'),
                'Agent presidence'
            ),
            'priorityItems' => $this->agentPresidencePriorities($query),
            'quickActions' => $this->roleQuickActions('agent_presidence'),
            'statistics' => $this->agentPresidenceStatistics($universite),
            'chartData' => $this->statusChartData(clone $query),
            'etablissementStatistics' => $this->presidentEtablissementStatistics($universite),
            'mentionChartData' => $this->mentionChartData(clone $query),
            'yearlyChartData' => $this->yearlyDiplomeChartData(clone $query),
            'etablissementAverageRanking' => $this->etablissementAverageRanking($universite),
        ];
    }

    public function presidentDashboardData(Request $request): array
    {
        $universite = $this->presidentUniversite($request);
        $query = $universite
            ? $this->universityDiplomeQuery($universite)
            : Diplome::whereRaw('1 = 0');
        $etablissementStatistics = $this->presidentEtablissementStatistics($universite);

        return [
            'universite' => $universite,
            'dashboardContext' => $this->dashboardContext(
                'Espace president',
                $universite?->nom ?? 'Aucune universite rattachee',
                'Identifiez les diplomes a signer et les etablissements les plus charges.',
                'Ouvrir la gestion',
                route('role.president.gestion'),
                'President'
            ),
            'priorityItems' => $this->presidentPriorities($query),
            'quickActions' => $this->roleQuickActions('president'),
            'statistics' => $this->presidentStatistics($universite),
            'chartData' => $this->statusChartData(clone $query),
            'etablissementStatistics' => $etablissementStatistics,
            'mentionComparisonChartData' => $this->mentionByEtablissementChartData($universite),
            'etablissementAverageRanking' => $this->etablissementAverageRanking($universite),
        ];
    }

    public function supadmynDashboardData(Request $request): array
    {
        abort_unless($request->user()->role === 'supadmyn', 403);

        $roleCounts = User::query()
            ->select('role', DB::raw('count(*) as total'))
            ->groupBy('role')
            ->pluck('total', 'role')
            ->map(fn ($total) => (int) $total);

        $activeUsers = User::where('statut_compte', true)->count();
        $inactiveUsers = User::where('statut_compte', false)->count();
        $technicalAlerts = $this->technicalAlerts();

        return [
            'dashboardContext' => $this->dashboardContext(
                'Espace super administrateur',
                'Pilotage global de la plateforme',
                'Surveillez les comptes, les affectations et le flux global des diplomes.',
                'Administrer les utilisateurs',
                route('admin.users.index'),
                'Supadmyn'
            ),
            'priorityItems' => [],
            'quickActions' => $this->roleQuickActions('supadmyn'),
            'statistics' => [
                ['label' => 'Utilisateurs', 'value' => User::count(), 'icon' => 'fas fa-users', 'color' => 'bg-primary'],
                ['label' => 'Diplomes', 'value' => Diplome::count(), 'icon' => 'fas fa-graduation-cap', 'color' => 'bg-info'],
                ['label' => 'Etablissements', 'value' => Etablissement::count(), 'icon' => 'fas fa-school', 'color' => 'bg-warning'],
            ],
            'userRoleChartData' => [
                'labels' => $roleCounts->keys()->map(fn ($role) => str_replace('_', ' ', $role))->values(),
                'values' => $roleCounts->values(),
                'colors' => $this->chartColors($roleCounts->count()),
            ],
            'accountStatusChartData' => [
                'labels' => ['Actifs', 'Inactifs'],
                'values' => [$activeUsers, $inactiveUsers],
                'colors' => $this->chartColors(2),
            ],
            'globalFlowChartData' => $this->statusChartData(Diplome::query()),
            'globalMentionChartData' => $this->mentionChartData(Diplome::query()),
            'globalYearlyChartData' => $this->yearlyDiplomeChartData(Diplome::query()),
            'globalAverageRanking' => $this->etablissementAverageRanking(),
            'technicalAlerts' => $technicalAlerts,
        ];
    }

    public function agentScolariteEtablissement(Request $request): ?Etablissement
    {
        return Etablissement::where('agent_scolarite_id', $request->user()->id)->first();
    }

    public function doyenEtablissement(Request $request): ?Etablissement
    {
        return Etablissement::where('doyen_id', $request->user()->id)->first();
    }

    public function agentPresidenceUniversite(Request $request): ?Universite
    {
        return Universite::where('agent_presidence_id', $request->user()->id)->first();
    }

    public function presidentUniversite(Request $request): ?Universite
    {
        return Universite::where('president_id', $request->user()->id)->first();
    }

    public function etablissementCards(?Universite $universite)
    {
        if (! $universite) {
            return collect();
        }

        return Etablissement::where('universite_id', $universite->id)
            ->withCount([
                'diplomes as total_diplomes',
                'diplomes as actifs_count' => fn ($query) => $query->whereIn('statut_actuel', DiplomeStatut::activeValues()),
                'diplomes as a_signer_count' => fn ($query) => $query->whereIn('statut_actuel', DiplomeStatut::values([
                    DiplomeStatut::ENVOYE_DOYEN,
                    DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT,
                ])),
                'diplomes as remis_etudiant_count' => fn ($query) => $query->where('statut_actuel', DiplomeStatut::REMIS_ETUDIANT->value),
            ])
            ->orderBy('nom')
            ->get();
    }

    private function dashboardContext(string $title, string $subject, string $description, ?string $primaryLabel, ?string $primaryUrl, string $roleLabel): array
    {
        return compact('title', 'subject', 'description', 'primaryLabel', 'primaryUrl', 'roleLabel');
    }

    private function priorityItem(string $label, int $value, string $description, string $icon, string $level = 'primary', ?string $url = null): array
    {
        return compact('label', 'value', 'description', 'icon', 'level', 'url');
    }

    private function actionItem(string $label, string $description, string $icon, string $url, string $level = 'primary'): array
    {
        return compact('label', 'description', 'icon', 'url', 'level');
    }

    private function chartColors(int $count): array
    {
        $colors = [];

        for ($index = 0; $index < $count; $index++) {
            $colors[] = self::SOFT_CHART_COLORS[$index % count(self::SOFT_CHART_COLORS)];
        }

        return $colors;
    }

    private function countStatus($query, string|DiplomeStatut|array $statuses): int
    {
        $statuses = is_array($statuses) ? $statuses : [$statuses];
        $statuses = array_map(
            fn (string|DiplomeStatut $status) => $status instanceof DiplomeStatut ? $status->value : $status,
            $statuses
        );

        return (clone $query)->whereIn('statut_actuel', $statuses)->count();
    }

    private function agentScolaritePriorities($query): array
    {
        return [
            $this->priorityItem('A verifier', $this->countStatus($query, [DiplomeStatut::IMPORTE, DiplomeStatut::CORRIGE]), 'Diplomes importes ou corriges a controler.', 'fas fa-clipboard-check', 'warning', $this->diplomePriorityUrl('role.agent-scolarite.gestion', [DiplomeStatut::IMPORTE, DiplomeStatut::CORRIGE])),
            $this->priorityItem('Retours correction', $this->countStatus($query, DiplomeStatut::RENVOYE_CORRECTION), 'Dossiers renvoyes qui attendent une correction.', 'fas fa-undo', 'danger', $this->diplomePriorityUrl('role.agent-scolarite.gestion', DiplomeStatut::RENVOYE_CORRECTION)),
            $this->priorityItem('Recus de la presidence', $this->countStatus($query, DiplomeStatut::ENVOYE_SCOLARITE), 'Diplomes revenus a l etablissement.', 'fas fa-inbox', 'info', $this->diplomePriorityUrl('role.agent-scolarite.gestion', DiplomeStatut::ENVOYE_SCOLARITE)),
            $this->priorityItem('Prets au retrait', $this->countStatus($query, DiplomeStatut::PRET_RETRAIT), 'Diplomes disponibles pour remise a l etudiant.', 'fas fa-box-open', 'success', $this->diplomePriorityUrl('role.agent-scolarite.gestion', DiplomeStatut::PRET_RETRAIT)),
        ];
    }

    private function doyenPriorities($query): array
    {
        return [
            $this->priorityItem('A signer', $this->countStatus($query, DiplomeStatut::ENVOYE_DOYEN), 'Diplomes transmis par la scolarite.', 'fas fa-pen-nib', 'warning', $this->diplomePriorityUrl('role.doyen.gestion', DiplomeStatut::ENVOYE_DOYEN)),
            $this->priorityItem('Signes a transmettre', $this->countStatus($query, DiplomeStatut::SIGNE_DOYEN), 'Dossiers signes qui doivent partir a la presidence.', 'fas fa-paper-plane', 'primary', $this->diplomePriorityUrl('role.doyen.gestion', DiplomeStatut::SIGNE_DOYEN)),
            $this->priorityItem('Deja transmis', $this->countStatus($query, DiplomeStatut::ENVOYE_PRESIDENCE), 'Diplomes sortis du perimetre etablissement.', 'fas fa-check-circle', 'success', $this->diplomePriorityUrl('role.doyen.gestion', DiplomeStatut::ENVOYE_PRESIDENCE)),
        ];
    }

    private function agentPresidencePriorities($query): array
    {
        $aEnvoyer = (clone $query)
            ->where('statut_actuel', DiplomeStatut::SIGNE_PRESIDENT->value)
            ->whereNotNull('transmis_par_president_at')
            ->count();

        return [
            $this->priorityItem('A receptionner', $this->countStatus($query, DiplomeStatut::ENVOYE_PRESIDENCE), 'Diplomes envoyes par les etablissements.', 'fas fa-inbox', 'warning', $this->diplomePriorityUrl('role.agent-presidence.gestion', DiplomeStatut::ENVOYE_PRESIDENCE)),
            $this->priorityItem('A verifier', $this->countStatus($query, DiplomeStatut::RECEPTIONNE_PRESIDENCE), 'Dossiers a controler avant signature president.', 'fas fa-search', 'primary', $this->diplomePriorityUrl('role.agent-presidence.gestion', DiplomeStatut::RECEPTIONNE_PRESIDENCE)),
            $this->priorityItem('A envoyer aux etablissements', $aEnvoyer, 'Diplomes signes et transmis par le president.', 'fas fa-paper-plane', 'success', $this->diplomePriorityUrl('role.agent-presidence.gestion', DiplomeStatut::SIGNE_PRESIDENT, ['transmis_president' => '1'])),
        ];
    }

    private function presidentPriorities($query): array
    {
        return [
            $this->priorityItem('A signer', $this->countStatus($query, DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT), 'Diplomes prets pour signature president.', 'fas fa-pen-nib', 'warning', $this->diplomePriorityUrl('role.president.gestion', DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT)),
            $this->priorityItem('Signes a transmettre', (clone $query)->where('statut_actuel', DiplomeStatut::SIGNE_PRESIDENT->value)->whereNull('transmis_par_president_at')->count(), 'Dossiers signes a remettre a l agent presidence.', 'fas fa-share-square', 'primary', $this->diplomePriorityUrl('role.president.gestion', DiplomeStatut::SIGNE_PRESIDENT, ['transmis_president' => '0'])),
        ];
    }

    private function diplomePriorityUrl(string $routeName, string|DiplomeStatut|array $statuses, array $extraQuery = []): string
    {
        $statuses = is_array($statuses) ? array_values($statuses) : [$statuses];
        $statuses = array_map(
            fn (string|DiplomeStatut $status) => $status instanceof DiplomeStatut ? $status->value : $status,
            $statuses
        );
        $query = count($statuses) === 1
            ? ['statut' => $statuses[0]]
            : ['statuts' => implode('|', $statuses)];

        return route($routeName, array_merge($query, $extraQuery));
    }

    private function roleQuickActions(string $role): array
    {
        return match ($role) {
            'agent_scolarite' => [
                $this->actionItem('Ouvrir la gestion', 'Traiter les diplomes actifs et archives.', 'fas fa-briefcase', route('role.agent-scolarite.gestion')),
                $this->actionItem('Voir le profil', 'Verifier vos informations de compte.', 'fas fa-user', route('profile.edit'), 'secondary'),
            ],
            'doyen' => [
                $this->actionItem('Diplomes a signer', 'Acceder a la liste de validation.', 'fas fa-pen-nib', route('role.doyen.gestion')),
                $this->actionItem('Voir le profil', 'Verifier vos informations de compte.', 'fas fa-user', route('profile.edit'), 'secondary'),
            ],
            'agent_presidence' => [
                $this->actionItem('Choisir un etablissement', 'Filtrer les dossiers par structure.', 'fas fa-school', route('role.agent-presidence.gestion')),
                $this->actionItem('Voir le profil', 'Verifier vos informations de compte.', 'fas fa-user', route('profile.edit'), 'secondary'),
            ],
            'president' => [
                $this->actionItem('Ouvrir la gestion', 'Signer et transmettre les diplomes.', 'fas fa-signature', route('role.president.gestion')),
                $this->actionItem('Voir le profil', 'Verifier vos informations de compte.', 'fas fa-user', route('profile.edit'), 'secondary'),
            ],
            'supadmyn' => [
                $this->actionItem('Tous les diplomes', 'Consulter la liste globale.', 'fas fa-graduation-cap', route('admin.diplomes.index')),
                $this->actionItem('Utilisateurs', 'Administrer les comptes et affectations.', 'fas fa-users', route('admin.users.index')),
                $this->actionItem('Creer un compte', 'Ajouter un utilisateur rattache.', 'fas fa-user-plus', route('admin.users.create'), 'success'),
            ],
            default => [],
        };
    }

    private function agentScolariteStatistics(?Etablissement $etablissement): array
    {
        if (! $etablissement) {
            return [
                ['label' => 'Total diplomes', 'value' => 0, 'icon' => 'fas fa-graduation-cap', 'color' => 'bg-primary'],
                ['label' => 'A verifier', 'value' => 0, 'icon' => 'fas fa-clipboard-check', 'color' => 'bg-warning'],
                ['label' => 'Prets retrait', 'value' => 0, 'icon' => 'fas fa-box-open', 'color' => 'bg-success'],
                ['label' => "Remis à l'étudiant", 'value' => 0, 'icon' => 'fas fa-check-double', 'color' => 'bg-info'],
            ];
        }

        $counts = $this->diplomeStatusCounts(
            Diplome::where('etablissement_id', $etablissement->id)
        );

        return [
            ['label' => 'Total diplomes', 'value' => $counts['total'], 'icon' => 'fas fa-graduation-cap', 'color' => 'bg-primary'],
            ['label' => 'A verifier', 'value' => $counts[DiplomeStatut::IMPORTE->value] + $counts[DiplomeStatut::CORRIGE->value], 'icon' => 'fas fa-clipboard-check', 'color' => 'bg-warning'],
            ['label' => 'Prets retrait', 'value' => $counts[DiplomeStatut::PRET_RETRAIT->value], 'icon' => 'fas fa-box-open', 'color' => 'bg-success'],
            ['label' => "Remis à l'étudiant", 'value' => $counts[DiplomeStatut::REMIS_ETUDIANT->value], 'icon' => 'fas fa-check-double', 'color' => 'bg-info'],
        ];
    }

    private function doyenStatistics(?Etablissement $etablissement): array
    {
        if (! $etablissement) {
            return [
                ['label' => 'Total diplomes', 'value' => 0, 'icon' => 'fas fa-graduation-cap', 'color' => 'bg-primary'],
                ['label' => 'Signes par le doyen', 'value' => 0, 'icon' => 'fas fa-check-circle', 'color' => 'bg-success'],
                ['label' => 'Transmis presidence', 'value' => 0, 'icon' => 'fas fa-paper-plane', 'color' => 'bg-info'],
            ];
        }

        $counts = $this->diplomeStatusCounts(
            Diplome::where('etablissement_id', $etablissement->id)
        );

        return [
            ['label' => 'Total diplomes', 'value' => $counts['total'], 'icon' => 'fas fa-graduation-cap', 'color' => 'bg-primary'],
            ['label' => 'Signes par le doyen', 'value' => $counts[DiplomeStatut::SIGNE_DOYEN->value], 'icon' => 'fas fa-check-circle', 'color' => 'bg-success'],
            ['label' => 'Transmis presidence', 'value' => $counts[DiplomeStatut::ENVOYE_PRESIDENCE->value], 'icon' => 'fas fa-paper-plane', 'color' => 'bg-info'],
        ];
    }

    private function presidentStatistics(?Universite $universite): array
    {
        if (! $universite) {
            return [
                ['label' => 'Etablissements', 'value' => 0, 'icon' => 'fas fa-university', 'color' => 'bg-primary'],
                ['label' => 'Total diplomes', 'value' => 0, 'icon' => 'fas fa-graduation-cap', 'color' => 'bg-info'],
                ['label' => 'A signer', 'value' => 0, 'icon' => 'fas fa-pen-nib', 'color' => 'bg-warning'],
                ['label' => 'Signes president', 'value' => 0, 'icon' => 'fas fa-check-circle', 'color' => 'bg-success'],
            ];
        }

        $counts = $this->diplomeStatusCounts($this->universityDiplomeQuery($universite));

        return [
            ['label' => 'Etablissements', 'value' => $universite->etablissements()->count(), 'icon' => 'fas fa-university', 'color' => 'bg-primary'],
            ['label' => 'Total diplomes', 'value' => $counts['total'], 'icon' => 'fas fa-graduation-cap', 'color' => 'bg-info'],
            ['label' => 'A signer', 'value' => $counts[DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT->value], 'icon' => 'fas fa-pen-nib', 'color' => 'bg-warning'],
            ['label' => 'Signes president', 'value' => $counts[DiplomeStatut::SIGNE_PRESIDENT->value], 'icon' => 'fas fa-check-circle', 'color' => 'bg-success'],
        ];
    }

    private function agentPresidenceStatistics(?Universite $universite): array
    {
        if (! $universite) {
            return [
                ['label' => 'Etablissements', 'value' => 0, 'icon' => 'fas fa-university', 'color' => 'bg-primary'],
                ['label' => 'Total diplomes', 'value' => 0, 'icon' => 'fas fa-graduation-cap', 'color' => 'bg-info'],
                ['label' => 'Receptionnes', 'value' => 0, 'icon' => 'fas fa-inbox', 'color' => 'bg-warning'],
                ['label' => 'A envoyer scolarite', 'value' => 0, 'icon' => 'fas fa-paper-plane', 'color' => 'bg-success'],
            ];
        }

        $counts = $this->diplomeStatusCounts($this->universityDiplomeQuery($universite));
        $aEnvoyer = Diplome::whereHas('etablissement', fn ($query) => $query->where('universite_id', $universite->id))
            ->where('statut_actuel', DiplomeStatut::SIGNE_PRESIDENT->value)
            ->whereNotNull('transmis_par_president_at')
            ->count();

        return [
            ['label' => 'Etablissements', 'value' => $universite->etablissements()->count(), 'icon' => 'fas fa-university', 'color' => 'bg-primary'],
            ['label' => 'Total diplomes', 'value' => $counts['total'], 'icon' => 'fas fa-graduation-cap', 'color' => 'bg-info'],
            ['label' => 'Receptionnes', 'value' => $counts[DiplomeStatut::RECEPTIONNE_PRESIDENCE->value], 'icon' => 'fas fa-inbox', 'color' => 'bg-warning'],
            ['label' => 'A envoyer scolarite', 'value' => $aEnvoyer, 'icon' => 'fas fa-paper-plane', 'color' => 'bg-success'],
        ];
    }

    private function presidentEtablissementStatistics(?Universite $universite)
    {
        if (! $universite) {
            return collect();
        }

        return Etablissement::where('universite_id', $universite->id)
            ->withCount([
                'diplomes as total_diplomes',
                'diplomes as attente_signature_president_count' => fn ($query) => $query
                    ->where('statut_actuel', DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT->value),
                'diplomes as signes_president_count' => fn ($query) => $query
                    ->where('statut_actuel', DiplomeStatut::SIGNE_PRESIDENT->value),
                'diplomes as transmis_presidence_count' => fn ($query) => $query
                    ->whereIn('statut_actuel', DiplomeStatut::values([
                        DiplomeStatut::ENVOYE_PRESIDENCE,
                        DiplomeStatut::RECEPTIONNE_PRESIDENCE,
                        DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT,
                    ])),
            ])
            ->orderBy('nom')
            ->get();
    }

    private function statusChartData($query): array
    {
        $counts = $query
            ->select('statut_actuel', DB::raw('count(*) as total'))
            ->groupBy('statut_actuel')
            ->pluck('total', 'statut_actuel')
            ->map(fn ($total) => (int) $total);

        return [
            'labels' => $counts->keys()->values(),
            'values' => $counts->values(),
            'colors' => $counts->keys()
                ->map(fn (string $status) => DiplomeStatut::tryFrom($status)?->chartColor() ?? '#8a93a6')
                ->values(),
        ];
    }

    private function mentionChartData($query): array
    {
        $rows = (clone $query)
            ->whereNotNull('mention')
            ->where('mention', '<>', '')
            ->selectRaw('mention as label, count(*) as total')
            ->groupBy('mention')
            ->orderBy('label')
            ->get();

        return [
            'labels' => $rows->pluck('label')->values(),
            'values' => $rows->pluck('total')->map(fn ($total) => (int) $total)->values(),
            'colors' => $this->chartColors($rows->count()),
        ];
    }
    private function averageByFiliereChartData($query): array
    {
        $rows = (clone $query)
            ->join('etudiants', 'etudiants.id', '=', 'diplomes.etudiant_id')
            ->whereNotNull('diplomes.moyenne_generale')
            ->selectRaw("COALESCE(NULLIF(etudiants.filiere, ''), 'Non renseignee') as label, round(avg(diplomes.moyenne_generale), 2) as moyenne")
            ->groupByRaw("COALESCE(NULLIF(etudiants.filiere, ''), 'Non renseignee')")
            ->orderBy('label')
            ->get();

        return [
            'labels' => $rows->pluck('label')->values(),
            'values' => $rows->pluck('moyenne')->map(fn ($moyenne) => (float) $moyenne)->values(),
            'colors' => $this->chartColors($rows->count()),
            'precision' => 2,
        ];
    }

    private function yearlyDiplomeChartData($query): array
    {
        $rows = (clone $query)
            ->select('annee_obtention', DB::raw('count(*) as total'))
            ->groupBy('annee_obtention')
            ->orderBy('annee_obtention')
            ->get();

        return [
            'labels' => $rows->pluck('annee_obtention')->map(fn ($annee) => (string) $annee)->values(),
            'values' => $rows->pluck('total')->map(fn ($total) => (int) $total)->values(),
            'colors' => $this->chartColors($rows->count()),
        ];
    }

    private function mentionByEtablissementChartData(?Universite $universite = null): array
    {
        $rows = Diplome::query()
            ->join('etablissements', 'etablissements.id', '=', 'diplomes.etablissement_id')
            ->when($universite, fn ($query) => $query->where('etablissements.universite_id', $universite->id))
            ->whereNotNull('diplomes.mention')
            ->where('diplomes.mention', '<>', '')
            ->selectRaw("COALESCE(NULLIF(etablissements.abreviation, ''), etablissements.nom) as etablissement_label")
            ->selectRaw('diplomes.mention as mention_label')
            ->selectRaw('count(*) as total')
            ->groupByRaw("COALESCE(NULLIF(etablissements.abreviation, ''), etablissements.nom)")
            ->groupBy('diplomes.mention')
            ->orderBy('etablissement_label')
            ->get();

        $labels = $rows->pluck('etablissement_label')->unique()->values();
        $mentions = $rows->pluck('mention_label')->unique()->values();
        $colors = self::SOFT_CHART_COLORS;

        return [
            'labels' => $labels,
            'datasets' => $mentions->map(function ($mention, $index) use ($labels, $rows, $colors) {
                return [
                    'label' => $mention,
                    'data' => $labels->map(fn ($label) => (int) ($rows
                        ->first(fn ($row) => $row->etablissement_label === $label && $row->mention_label === $mention)
                        ?->total ?? 0))->values(),
                    'backgroundColor' => $colors[$index % count($colors)],
                ];
            })->values(),
            'stacked' => true,
        ];
    }
    private function etablissementAverageRanking(?Universite $universite = null)
    {
        return Etablissement::query()
            ->leftJoin('diplomes', 'diplomes.etablissement_id', '=', 'etablissements.id')
            ->when($universite, fn ($query) => $query->where('etablissements.universite_id', $universite->id))
            ->select('etablissements.id', 'etablissements.nom', 'etablissements.abreviation')
            ->selectRaw('count(diplomes.id) as total_diplomes')
            ->selectRaw('round(avg(diplomes.moyenne_generale), 2) as moyenne_generale')
            ->groupBy('etablissements.id', 'etablissements.nom', 'etablissements.abreviation')
            ->orderByDesc('moyenne_generale')
            ->orderBy('etablissements.nom')
            ->get();
    }

    private function technicalAlerts(): array
    {
        $inactiveUsers = User::where('statut_compte', false)->count();
        $missingRoleAssignments = User::where(function ($query) {
            $query->where(fn ($query) => $query->where('role', 'doyen')->whereDoesntHave('etablissementDirige'))
                ->orWhere(fn ($query) => $query->where('role', 'agent_scolarite')->whereDoesntHave('etablissementScolarite'))
                ->orWhere(fn ($query) => $query->where('role', 'president')->whereDoesntHave('universitePresidee'))
                ->orWhere(fn ($query) => $query->where('role', 'agent_presidence')->whereDoesntHave('universiteAgentPresidence'));
        })->count();
        $lateCorrections = Diplome::where('statut_actuel', DiplomeStatut::RENVOYE_CORRECTION->value)
            ->where('updated_at', '<', now()->subDays(15))
            ->count();

        return [
            [
                'key' => 'inactive_users',
                'label' => 'Comptes inactifs',
                'value' => $inactiveUsers,
                'level' => $inactiveUsers > 0 ? 'warning' : 'success',
                'message' => $inactiveUsers > 0 ? 'Des comptes sont desactives.' : 'Tous les comptes sont actifs.',
                'url' => route('admin.users.index', ['statut_compte' => '0']),
            ],
            [
                'key' => 'missing_assignments',
                'label' => 'Affectations manquantes',
                'value' => $missingRoleAssignments,
                'level' => $missingRoleAssignments > 0 ? 'warning' : 'success',
                'message' => $missingRoleAssignments > 0 ? 'Certains roles ne sont pas rattaches a une structure.' : 'Les roles structurels sont affectes.',
                'url' => route('admin.users.index', ['assignment_missing' => '1']),
            ],
            [
                'key' => 'late_corrections',
                'label' => 'Corrections en retard',
                'value' => $lateCorrections,
                'level' => $lateCorrections > 0 ? 'danger' : 'success',
                'message' => $lateCorrections > 0 ? 'Des dossiers sont en correction depuis plus de 15 jours.' : 'Aucun retard de correction detecte.',
                'url' => route('admin.diplomes.index', [
                    'statut' => DiplomeStatut::RENVOYE_CORRECTION->value,
                    'late_correction' => '1',
                ]),
            ],
        ];
    }

    private function universityDiplomeQuery(Universite $universite)
    {
        return Diplome::whereHas('etablissement', fn ($query) => $query->where('universite_id', $universite->id));
    }

    private function diplomeStatusCounts($query): array
    {
        $statusCounts = $query
            ->select('statut_actuel', DB::raw('count(*) as total'))
            ->groupBy('statut_actuel')
            ->pluck('total', 'statut_actuel')
            ->map(fn ($total) => (int) $total);

        $counts = ['total' => $statusCounts->sum()];

        foreach (DiplomeStatut::cases() as $status) {
            $counts[$status->value] = $statusCounts->get($status->value, 0);
        }

        return $counts;
    }
}
