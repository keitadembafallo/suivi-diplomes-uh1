<x-app-layout>
    <x-slot name="header">
        <h1>Statistiques president</h1>
    </x-slot>

    <div class="section-body">
        @include('diplomes.partials.statistics', ['statistics' => $statistics])

        @php
            $statusStatistics = collect($statistics)
                ->reject(fn ($statistic) => $statistic['label'] === 'Etablissements')
                ->values();

            $etablissementChartData = $etablissementStatistics->map(fn ($etablissement) => [
                'label' => $etablissement->abreviation ?: $etablissement->nom,
                'total' => (int) $etablissement->total_diplomes,
                'transmis' => (int) $etablissement->transmis_presidence_count,
                'aSigner' => (int) $etablissement->attente_signature_president_count,
                'signes' => (int) $etablissement->signes_president_count,
            ])->values();
        @endphp

        <div class="row">
            <div class="col-lg-5 col-12">
                <div class="card">
                    <div class="card-header">
                        <h4>Repartition globale</h4>
                    </div>
                    <div class="card-body">
                        <div class="chart-box chart-box-sm">
                            <canvas id="president-status-chart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-7 col-12">
                <div class="card">
                    <div class="card-header">
                        <h4>Diplomes par etablissement</h4>
                    </div>
                    <div class="card-body">
                        <div class="chart-box">
                            <canvas id="president-etablissement-chart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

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
                                <th>Total diplomes</th>
                                <th>Transmis presidence</th>
                                <th>A signer</th>
                                <th>Signes president</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($etablissementStatistics as $etablissement)
                                <tr>
                                    <td>{{ $etablissement->nom }}</td>
                                    <td>{{ $etablissement->total_diplomes }}</td>
                                    <td>{{ $etablissement->transmis_presidence_count }}</td>
                                    <td>{{ $etablissement->attente_signature_president_count }}</td>
                                    <td>{{ $etablissement->signes_president_count }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted">Aucun etablissement rattache.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @push('styles')
        <style>
            .chart-box {
                position: relative;
                min-height: 320px;
            }

            .chart-box-sm {
                min-height: 280px;
            }

            .chart-box canvas {
                width: 100% !important;
                height: 100% !important;
            }
        </style>
    @endpush

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                if (!window.Chart) {
                    return;
                }

                var statusStats = @json($statusStatistics);
                var etablissementStats = @json($etablissementChartData);
                var chartColors = ['#6777ef', '#3abaf4', '#ffa426', '#47c363', '#fc544b'];

                var statusCanvas = document.getElementById('president-status-chart');
                if (statusCanvas && statusStats.length > 0) {
                    new Chart(statusCanvas, {
                        type: 'doughnut',
                        data: {
                            labels: statusStats.map(function (item) { return item.label; }),
                            datasets: [{
                                data: statusStats.map(function (item) { return item.value; }),
                                backgroundColor: chartColors,
                                borderWidth: 0
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom'
                                }
                            }
                        }
                    });
                }

                var etablissementCanvas = document.getElementById('president-etablissement-chart');
                if (etablissementCanvas && etablissementStats.length > 0) {
                    new Chart(etablissementCanvas, {
                        type: 'bar',
                        data: {
                            labels: etablissementStats.map(function (item) { return item.label; }),
                            datasets: [
                                {
                                    label: 'Total diplomes',
                                    data: etablissementStats.map(function (item) { return item.total; }),
                                    backgroundColor: '#6777ef'
                                },
                                {
                                    label: 'Transmis presidence',
                                    data: etablissementStats.map(function (item) { return item.transmis; }),
                                    backgroundColor: '#3abaf4'
                                },
                                {
                                    label: 'A signer',
                                    data: etablissementStats.map(function (item) { return item.aSigner; }),
                                    backgroundColor: '#ffa426'
                                },
                                {
                                    label: 'Signes president',
                                    data: etablissementStats.map(function (item) { return item.signes; }),
                                    backgroundColor: '#47c363'
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        precision: 0
                                    }
                                }
                            },
                            plugins: {
                                legend: {
                                    position: 'bottom'
                                }
                            }
                        }
                    });
                }
            });
        </script>
    @endpush
</x-app-layout>
