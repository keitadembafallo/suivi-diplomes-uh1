<x-app-layout>
    <x-slot name="header">
        <h1>Espace super administrateur</h1>
    </x-slot>

    <div class="section-body">
        @include('roles.partials.dashboard-hero', ['context' => $dashboardContext])
        @if (! empty($priorityItems))
            @include('roles.partials.dashboard-priorities', ['items' => $priorityItems])
        @endif

        @include('roles.partials.dashboard-section-title', [
            'eyebrow' => 'Vue d ensemble',
            'title' => 'Indicateurs globaux',
            'description' => 'Les volumes principaux de la plateforme.',
        ])
        @include('diplomes.partials.statistics', ['statistics' => $statistics])

        @include('roles.partials.dashboard-section-title', [
            'eyebrow' => 'Analyse',
            'title' => 'Repartition globale',
            'description' => 'Les graphiques completent la lecture globale de la plateforme.',
        ])
        <div class="row">
            <div class="col-lg-6 col-12">
                @include('roles.partials.dashboard-chart', [
                    'chartId' => 'supadmyn-role-chart',
                    'title' => 'Utilisateurs par role',
                    'chartData' => $userRoleChartData,
                    'type' => 'bar',
                ])
            </div>
            <div class="col-lg-6 col-12">
                @include('roles.partials.dashboard-chart', [
                    'chartId' => 'supadmyn-status-chart',
                    'title' => 'Statut des comptes',
                    'chartData' => $accountStatusChartData,
                    'type' => 'doughnut',
                ])
            </div>
        </div>

        <div class="row">
            <div class="col-lg-4 col-12">
                @include('roles.partials.dashboard-chart', [
                    'chartId' => 'supadmyn-flow-chart',
                    'title' => 'Flux des diplomes',
                    'chartData' => $globalFlowChartData,
                    'type' => 'doughnut',
                ])
            </div>
            <div class="col-lg-4 col-12">
                @include('roles.partials.dashboard-chart', [
                    'chartId' => 'supadmyn-mentions-chart',
                    'title' => 'Mentions globales',
                    'chartData' => $globalMentionChartData,
                    'type' => 'doughnut',
                ])
            </div>
            <div class="col-lg-4 col-12">
                @include('roles.partials.dashboard-chart', [
                    'chartId' => 'supadmyn-yearly-chart',
                    'title' => 'Evolution pluriannuelle',
                    'chartData' => $globalYearlyChartData,
                    'type' => 'bar',
                ])
            </div>
        </div>

        @include('roles.partials.dashboard-section-title', [
            'eyebrow' => 'Surveillance',
            'title' => 'Sante et classements',
            'description' => 'Les alertes et les structures a suivre.',
        ])
        <div class="row">
            <div class="col-lg-6 col-12">
                <div class="card" id="technical-alerts">
                    <div class="card-header">
                        <h4>Surveillance technique</h4>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Controle</th>
                                        <th>Valeur</th>
                                        <th>Etat</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($technicalAlerts as $alert)
                                        <tr>
                                            <td>
                                                @if (! empty($alert['url']))
                                                    <a href="{{ $alert['url'] }}" class="font-weight-bold">{{ $alert['label'] }}</a>
                                                @else
                                                    <strong>{{ $alert['label'] }}</strong>
                                                @endif
                                                <div class="text-muted small">{{ $alert['message'] }}</div>
                                            </td>
                                            <td>{{ number_format((int) $alert['value'], 0, ',', ' ') }}</td>
                                            <td>
                                                <span class="badge badge-{{ $alert['level'] }}">
                                                    {{ $alert['level'] === 'success' ? 'OK' : 'A verifier' }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 col-12">
                <div class="card">
                    <div class="card-header">
                        <h4>Classement par moyenne</h4>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Rang</th>
                                        <th>Etablissement</th>
                                        <th>Diplomes</th>
                                        <th>Moyenne</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($globalAverageRanking as $etablissement)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>{{ $etablissement->nom }}</td>
                                            <td>{{ $etablissement->total_diplomes }}</td>
                                            <td>{{ $etablissement->moyenne_generale !== null ? number_format((float) $etablissement->moyenne_generale, 2, ',', ' ') : 'Non renseignee' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">Aucune moyenne disponible.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @include('roles.partials.dashboard-quick-actions', ['actions' => $quickActions])
    </div>
</x-app-layout>
