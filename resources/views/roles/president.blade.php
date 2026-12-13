<x-app-layout>
    <x-slot name="header">
        <h1>Espace president</h1>
    </x-slot>

    <div class="section-body">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @include('roles.partials.dashboard-hero', ['context' => $dashboardContext])
        @include('roles.partials.dashboard-priorities', ['items' => $priorityItems])

        @include('roles.partials.dashboard-section-title', [
            'eyebrow' => 'Vue d ensemble',
            'title' => 'Indicateurs de signature',
            'description' => 'Les volumes essentiels pour piloter la signature presidentielle.',
        ])
        @include('diplomes.partials.statistics', ['statistics' => $statistics])

        @include('roles.partials.dashboard-section-title', [
            'eyebrow' => 'Analyse',
            'title' => 'Suivi par etablissement',
            'description' => 'Les graphiques et tableaux donnent le detail apres les priorites.',
        ])
        <div class="row">
            <div class="col-lg-5 col-12">
                @include('roles.partials.dashboard-chart', [
                    'chartId' => 'president-status-chart',
                    'title' => 'Repartition globale',
                    'chartData' => $chartData,
                    'type' => 'doughnut',
                ])
            </div>
            <div class="col-lg-7 col-12">
                <div class="card">
                    <div class="card-header">
                        <h4>Statistiques par etablissement</h4>
                        @if ($universite)
                            <div class="card-header-action text-muted">{{ $universite->nom }}</div>
                        @endif
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Etablissement</th>
                                        <th>Total</th>
                                        <th>A signer</th>
                                        <th>Signes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($etablissementStatistics as $etablissement)
                                        <tr>
                                            <td>{{ $etablissement->nom }}</td>
                                            <td>{{ $etablissement->total_diplomes }}</td>
                                            <td>{{ $etablissement->attente_signature_president_count }}</td>
                                            <td>{{ $etablissement->signes_president_count }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">Aucun etablissement rattache.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <a href="{{ route('role.president.gestion') }}" class="btn btn-primary mt-2">Ouvrir la gestion</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                @include('roles.partials.dashboard-chart', [
                    'chartId' => 'president-mentions-etablissement-chart',
                    'title' => 'Mentions par etablissement',
                    'chartData' => $mentionComparisonChartData,
                    'type' => 'bar',
                ])
            </div>
        </div>

        @include('roles.partials.dashboard-section-title', [
            'eyebrow' => 'Classement',
            'title' => 'Moyennes par etablissement',
            'description' => 'Une aide au pilotage global de votre universite.',
        ])
        <div class="card">
            <div class="card-header">
                <h4>Classement par moyenne</h4>
                @if ($universite)
                    <div class="card-header-action text-muted">{{ $universite->nom }}</div>
                @endif
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Rang</th>
                                <th>Etablissement</th>
                                <th>Diplomes</th>
                                <th>Moyenne generale</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($etablissementAverageRanking as $etablissement)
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

        @include('roles.partials.dashboard-quick-actions', ['actions' => $quickActions])
    </div>
</x-app-layout>
