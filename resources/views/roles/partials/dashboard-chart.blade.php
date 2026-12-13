@php
    $type = $type ?? 'doughnut';
    $hasChartData = collect($chartData['labels'] ?? [])->isNotEmpty();
@endphp

<div class="card">
    <div class="card-header">
        <h4>{{ $title }}</h4>
    </div>
    <div class="card-body">
        @if ($hasChartData)
            <div class="chart-box">
                <canvas id="{{ $chartId }}"></canvas>
            </div>
        @else
            <div class="dashboard-empty-state">
                <i class="fas fa-chart-pie"></i>
                <p>Aucune donnee disponible pour ce graphique.</p>
            </div>
        @endif
    </div>
</div>

@once
    @push('styles')
        <style>
            .chart-box {
                position: relative;
                height: 300px;
                min-height: 300px;
            }

            .chart-box canvas {
                width: 100% !important;
                height: 300px !important;
            }
        </style>
    @endpush
@endonce

@if ($hasChartData)
    @push('scripts')
        <script>
            (function () {
                var renderAttempts = 0;
                var maxRenderAttempts = 30;

                function normalizeDatasets(datasets) {
                    if (!Array.isArray(datasets)) {
                        datasets = Object.values(datasets || {});
                    }

                    return datasets.map(function (dataset) {
                        dataset.data = Array.isArray(dataset.data)
                            ? dataset.data
                            : Object.values(dataset.data || {});

                        return dataset;
                    });
                }

                function renderDashboardChart() {
                    if (!window.Chart) {
                        if (renderAttempts < maxRenderAttempts) {
                            renderAttempts++;
                            setTimeout(renderDashboardChart, 100);
                        }

                        return;
                    }

                    var canvas = document.getElementById('{{ $chartId }}');
                    var chartData = @json($chartData);
                    var datasets = chartData.datasets || [{
                        label: '{{ $title }}',
                        data: chartData.values,
                        backgroundColor: chartData.colors || ['#5f75b8', '#68a9c9', '#d2a14a', '#6fa47d', '#c96a62', '#8a93a6', '#9bb7d4'],
                        borderWidth: 0
                    }];
                    datasets = normalizeDatasets(datasets);
                    var precision = chartData.precision === undefined ? 0 : chartData.precision;
                    var shouldShowLegend = !('{{ $type }}' === 'bar' && datasets.length === 1 && datasets[0].label === @json($title));

                    if (!canvas || !chartData.labels || chartData.labels.length === 0) {
                        return;
                    }

                    requestAnimationFrame(function () {
                        try {
                            new Chart(canvas, {
                                type: '{{ $type }}',
                                data: {
                                    labels: chartData.labels,
                                    datasets: datasets
                                },
                                options: {
                                    responsive: true,
                                    animation: false,
                                    maintainAspectRatio: false,
                                    resizeDelay: 150,
                                    scales: '{{ $type }}' === 'bar' ? {
                                        x: {
                                            stacked: chartData.stacked === true
                                        },
                                        y: {
                                            beginAtZero: true,
                                            stacked: chartData.stacked === true,
                                            ticks: {
                                                precision: precision
                                            }
                                        }
                                    } : {},
                                    plugins: {
                                        legend: {
                                            display: shouldShowLegend,
                                            position: 'bottom'
                                        }
                                    },
                                    interaction: {
                                        intersect: false
                                    }
                                }
                            });
                        } catch (error) {
                            console.error('Erreur graphique {{ $chartId }}', error);
                        }
                    });
                }

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', renderDashboardChart);
                } else {
                    renderDashboardChart();
                }
            })();
        </script>
    @endpush
@endif
