<x-app-layout>
    <x-slot name="header">
        <h1>Espace agent présidence</h1>
    </x-slot>

    <div class="section-body">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        @include('roles.partials.dashboard-hero', ['context' => $dashboardContext])
        @include('roles.partials.dashboard-priorities', ['items' => $priorityItems])

        @include('roles.partials.dashboard-section-title', [
            'eyebrow' => 'Vue d ensemble',
            'title' => 'Indicateurs de présidence',
            'description' => 'Les volumes clés pour suivre les dossiers entrants et sortants.',
        ])
        @include('diplomes.partials.statistics', ['statistics' => $statistics])

        @include('roles.partials.dashboard-section-title', [
            'eyebrow' => 'Analyse',
            'title' => 'Répartition et évolution',
            'description' => 'Les graphiques complètent les priorités opérationnelles.',
        ])
        <div class="row">
            <div class="col-12">
                @include('roles.partials.dashboard-chart', [
                    'chartId' => 'agent-presidence-status-chart',
                    'title' => 'Répartition des statuts',
                    'chartData' => $chartData,
                    'type' => 'doughnut',
                ])
            </div>
        </div>

        <div class="row">
            <div class="col-lg-6 col-12">
                @include('roles.partials.dashboard-chart', [
                    'chartId' => 'agent-presidence-mentions-chart',
                    'title' => 'Répartition des mentions',
                    'chartData' => $mentionChartData,
                    'type' => 'doughnut',
                ])
            </div>
            <div class="col-lg-6 col-12">
                @include('roles.partials.dashboard-chart', [
                    'chartId' => 'agent-presidence-yearly-chart',
                    'title' => 'Évolution pluriannuelle',
                    'chartData' => $yearlyChartData,
                    'type' => 'bar',
                ])
            </div>
        </div>

        @include('roles.partials.dashboard-section-title', [
            'eyebrow' => 'Classement',
            'title' => 'Moyennes par établissement',
            'description' => 'Un tableau court pour repérer les structures à suivre.',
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
                                <th>Établissement</th>
                                <th>Diplômes</th>
                                <th>Moyenne générale</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($etablissementAverageRanking as $etablissement)
                                <tr>
                                    <td>{{ $etablissement->nom }}</td>
                                    <td>{{ $etablissement->total_diplomes }}</td>
                                    <td>{{ $etablissement->moyenne_generale !== null ? number_format((float) $etablissement->moyenne_generale, 2, ',', ' ') : 'Non renseignée' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted">Aucune moyenne disponible.</td>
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
