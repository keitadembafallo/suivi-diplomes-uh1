@include('roles.partials.dashboard-section-title', [
    'eyebrow' => 'Actions rapides',
    'title' => 'Accès directs',
    'description' => 'Les raccourcis les plus utiles pour votre rôle.',
])

@if (! empty($actions))
    <div class="dashboard-action-grid">
        @foreach ($actions as $action)
            @php
                $level = $action['level'] ?? 'primary';
            @endphp
            <a href="{{ $action['url'] }}" class="dashboard-action-card dashboard-action-{{ $level }}">
                <span class="dashboard-action-icon"><i class="{{ $action['icon'] ?? 'fas fa-arrow-right' }}"></i></span>
                <span>
                    <strong>{{ $action['label'] }}</strong>
                    <small>{{ $action['description'] ?? '' }}</small>
                </span>
            </a>
        @endforeach
    </div>
@endif
