@php
    use App\Enums\DiplomeStatut;

    $historiques = $diplome->historiqueStatuts;

    if (! $historiques->contains('statut', DiplomeStatut::IMPORTE)) {
        $historiques = $historiques->push((object) [
            'date' => $diplome->created_at,
            'statut' => DiplomeStatut::IMPORTE,
            'acteur' => null,
            'motif_rejet' => null,
            'commentaires' => 'Import initial du diplôme.',
        ]);
    }

    $historiques = $historiques->sortByDesc('date');
    $showReturn = $showReturn ?? false;
@endphp

<div class="card diploma-history-card">
    <div class="card-header diploma-history-header">
        <div>
            <span class="diploma-history-kicker">Dossier diplome</span>
            <h4>{{ $diplome->numero_diplome }}</h4>
        </div>
        @if ($showReturn && isset($diplomeListUrl))
            <div class="card-header-action">
                <a href="{{ $diplomeListUrl }}" class="btn btn-sm btn-outline-secondary">Retour</a>
            </div>
        @endif
    </div>
    <div class="card-body">
        <div class="diploma-summary">
            <div class="diploma-summary-item">
                <span>Etudiant</span>
                <strong>{{ $diplome->identite_etudiant }}</strong>
            </div>
            <div class="diploma-summary-item">
                <span>Etablissement</span>
                <strong>{{ $diplome->etablissement?->nom }}</strong>
            </div>
            <div class="diploma-summary-item">
                <span>Diplome</span>
                <strong>{{ $diplome->type_diplome }}</strong>
            </div>
            <div class="diploma-summary-item">
                <span>Statut actuel</span>
                <strong>{{ $diplome->statut_actuel->value }}</strong>
            </div>
        </div>

        <div class="diploma-timeline">
            @forelse ($historiques as $historique)
                @php
                    $statutValue = $historique->statut instanceof DiplomeStatut ? $historique->statut->value : (string) $historique->statut;
                    $statut = $historique->statut instanceof DiplomeStatut ? $historique->statut : DiplomeStatut::tryFrom($statutValue);
                    $style = [
                        'class' => $statut?->timelineClass() ?? 'secondary',
                        'icon' => $statut?->iconClass() ?? 'fas fa-history',
                        'badge' => $statut?->badgeClass() ?? 'diplome-status-badge diplome-status-badge-imported',
                    ];
                    $actorName = trim(($historique->acteur?->firstname ?? '').' '.($historique->acteur?->name ?? '')) ?: 'Systeme';
                @endphp

                <article class="diploma-timeline-item diploma-timeline-item-{{ $style['class'] }}">
                    <div class="diploma-timeline-marker">
                        <i class="{{ $style['icon'] }}"></i>
                    </div>
                    <div class="diploma-timeline-content">
                        <div class="diploma-timeline-top">
                            <div>
                                <span class="diploma-timeline-date">
                                    {{ $historique->date?->format('d/m/Y H:i') ?? 'Date non renseignee' }}
                                </span>
                                <h5>{{ $statutValue }}</h5>
                            </div>
                            <span class="{{ $style['badge'] }}">
                                {{ $statutValue }}
                            </span>
                        </div>

                        <div class="diploma-timeline-meta">
                            <span class="diploma-actor-avatar">
                                {{ strtoupper(substr($actorName, 0, 1)) }}
                            </span>
                            <div>
                                <strong>{{ $actorName }}</strong>
                                @if ($historique->acteur?->role)
                                    <small>{{ $historique->acteur->role }}</small>
                                @endif
                            </div>
                        </div>

                        @if ($historique->motif_rejet || $historique->commentaires)
                            <div class="diploma-timeline-note">
                                @if ($historique->motif_rejet)
                                    <p><strong>Motif :</strong> {{ $historique->motif_rejet }}</p>
                                @endif
                                @if ($historique->commentaires)
                                    <p>{{ $historique->commentaires }}</p>
                                @endif
                            </div>
                        @endif
                    </div>
                </article>
            @empty
                <div class="diploma-history-empty">
                    <i class="fas fa-history"></i>
                    <p>Aucun historique enregistre.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
