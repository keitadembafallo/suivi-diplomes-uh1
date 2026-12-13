<div class="dashboard-hero">
    <div>
        <span class="dashboard-hero-role">{{ $context['roleLabel'] ?? 'Tableau de bord' }}</span>
        <p class="dashboard-hero-subject">{{ $context['subject'] ?? '' }}</p>
        <p class="dashboard-hero-description">{{ $context['description'] ?? '' }}</p>
    </div>

    @if (! empty($context['primaryUrl']) && ! empty($context['primaryLabel']))
        <a href="{{ $context['primaryUrl'] }}" class="btn btn-primary dashboard-hero-action">
            {{ $context['primaryLabel'] }}
        </a>
    @endif
</div>
