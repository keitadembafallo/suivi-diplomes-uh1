<x-app-layout>
    <x-slot name="header">
        <h1>Espace agent scolarité</h1>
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
            'title' => 'Indicateurs de scolarité',
            'description' => 'Un résumé rapide du volume et des états importants.',
        ])
        @include('diplomes.partials.statistics', ['statistics' => $statistics])

        @include('roles.partials.dashboard-section-title', [
            'eyebrow' => 'Analyse',
            'title' => 'Répartition et évolution',
            'description' => 'Les graphiques arrivent après les priorités pour garder le travail du jour visible.',
        ])
        <div class="row">
            <div class="col-12">
                @include('roles.partials.dashboard-chart', [
                    'chartId' => 'agent-scolarite-status-chart',
                    'title' => 'Répartition des statuts',
                    'chartData' => $chartData,
                    'type' => 'doughnut',
                ])
            </div>
        </div>

        <div class="row">
            <div class="col-lg-4 col-12">
                @include('roles.partials.dashboard-chart', [
                    'chartId' => 'agent-scolarite-mentions-chart',
                    'title' => 'Répartition des mentions',
                    'chartData' => $mentionChartData,
                    'type' => 'doughnut',
                ])
            </div>
            <div class="col-lg-4 col-12">
                @include('roles.partials.dashboard-chart', [
                    'chartId' => 'agent-scolarite-filiere-average-chart',
                    'title' => 'Moyenne par filiere',
                    'chartData' => $filiereAverageChartData,
                    'type' => 'bar',
                ])
            </div>
            <div class="col-lg-4 col-12">
                @include('roles.partials.dashboard-chart', [
                    'chartId' => 'agent-scolarite-yearly-chart',
                    'title' => 'Évolution pluriannuelle',
                    'chartData' => $yearlyChartData,
                    'type' => 'bar',
                ])
            </div>
        </div>

        @include('roles.partials.dashboard-quick-actions', ['actions' => $quickActions])
    </div>
</x-app-layout>
