@php
    $exportFilters = request()->only([
        'statut',
        'statuts',
        'annee',
        'type_diplome',
        'mention',
        'specialite',
        'numero_diplome',
        'etablissement_id',
        'transmis_president',
        'late_correction',
    ]);
    $exportParams = array_merge(
        ['context' => $context],
        $exportFilters,
        array_filter([
            'etablissement_id' => $etablissementId ?? null,
        ], fn ($value) => $value !== null && $value !== '')
    );
    $buttonSize = $buttonSize ?? 'btn-sm';
@endphp

<div class="d-flex flex-wrap align-items-center {{ $class ?? '' }}" data-export-actions="{{ $exportActionId ?? 'default' }}">
    <a href="{{ route('exports.excel', array_merge(['resource' => 'diplomes'], $exportParams)) }}"
       class="btn {{ $buttonSize }} btn-outline-success mb-2"
       data-export-link
       data-export-resource="diplomes">
        <i class="fas fa-file-excel mr-1"></i> Exporter diplomes
    </a>
</div>
