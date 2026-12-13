@include('roles.partials.dashboard-section-title', [
    'eyebrow' => 'Priorités',
    'title' => 'A traiter en premier',
    'description' => 'Les points qui demandent votre attention immédiate.',
])

@if (! empty($items))
    <div class="dashboard-priority-grid">
        @foreach ($items as $item)
            @php
                $level = $item['level'] ?? 'primary';
            @endphp
            <article class="dashboard-priority-card dashboard-priority-{{ $level }}">
                <div class="dashboard-priority-icon">
                    <i class="{{ $item['icon'] ?? 'fas fa-bell' }}"></i>
                </div>
                <div class="dashboard-priority-content">
                    <span>{{ $item['label'] }}</span>
                    <strong>{{ number_format((int) ($item['value'] ?? 0), 0, ',', ' ') }}</strong>
                    <p>{{ $item['description'] ?? '' }}</p>
                    @if (! empty($item['url']))
                        <a href="{{ $item['url'] }}">Consulter</a>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
@else
    <div class="dashboard-empty-state">
        <i class="fas fa-check-circle"></i>
        <p>Aucune priorité à traiter pour le moment.</p>
    </div>
@endif
