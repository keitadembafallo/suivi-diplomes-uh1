@if (! empty($statistics))
    <div class="row">
        @foreach ($statistics as $statistic)
            <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6 col-12">
                <div class="card card-statistic-1">
                    <div class="card-icon {{ $statistic['color'] ?? 'bg-primary' }}">
                        <i class="{{ $statistic['icon'] ?? 'fas fa-chart-bar' }}"></i>
                    </div>
                    <div class="card-wrap">
                        <div class="card-header">
                            <h4>{{ $statistic['label'] }}</h4>
                        </div>
                        <div class="card-body">
                            {{ number_format((int) $statistic['value'], 0, ',', ' ') }}
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
