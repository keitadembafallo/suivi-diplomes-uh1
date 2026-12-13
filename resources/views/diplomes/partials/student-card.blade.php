<div class="col-xl-4 col-md-6 col-12">
    <article class="card diplome-student-card {{ ($active ?? false) ? 'is-selected' : '' }}">
        <div class="card-body">
            <div class="d-flex align-items-start justify-content-between mb-3">
                <div>
                    <span class="text-muted">Diplome</span>
                    <h5 class="mb-0">{{ $diplome->type_diplome }}</h5>
                </div>
                <div class="diplome-student-card-badges">
                    <span class="student-selected-badge {{ ($active ?? false) ? '' : 'd-none' }}" data-student-selected-badge>Sélectionné</span>
                    <span class="badge badge-primary">{{ $diplome->annee_obtention }}</span>
                </div>
            </div>

            <div class="mb-3">
                <small class="text-muted d-block">Etablissement</small>
                <strong>{{ $diplome->etablissement?->nom ?? 'Non renseigne' }}</strong>
            </div>

            <div class="mb-3">
                <small class="text-muted d-block">Statut</small>
                @include('diplomes.partials.datatable-status-cell', ['diplome' => $diplome])
            </div>

            @if ($inlineHistory ?? false)
                <button type="button"
                        class="btn {{ ($active ?? false) ? 'btn-primary' : 'btn-outline-primary' }} btn-block"
                        data-student-diplome-trigger
                        data-target="#student-diplome-history-{{ $diplome->id }}"
                        data-label="{{ $diplome->type_diplome }}"
                        data-meta="{{ $diplome->annee_obtention ?: 'Année non renseignée' }} · {{ $diplome->etablissement?->nom ?? 'Non renseigné' }}">
                    Afficher
                </button>
            @else
                <a href="{{ route('diplomes.show', $diplome) }}" class="btn btn-outline-primary btn-block">
                    Afficher
                </a>
            @endif
        </div>
    </article>
</div>