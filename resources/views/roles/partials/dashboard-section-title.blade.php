<div class="dashboard-section-title">
    <div>
        <span>{{ $eyebrow ?? 'Tableau de bord' }}</span>
        <h3>{{ $title }}</h3>
    </div>
    @isset($description)
        <p>{{ $description }}</p>
    @endisset
</div>
