@php
    use App\Enums\DiplomeStatut;
@endphp

@if (in_array($context, ['agent_scolarite', 'agent_scolarite_archives', 'supadmyn'], true))
    <a href="{{ route('diplomes.etudiant.show', $diplome) }}" class="btn btn-sm btn-outline-secondary mb-1">
        Détails
    </a>
    <a href="{{ route('diplomes.show', $diplome) }}" class="btn btn-sm btn-outline-primary mb-1">
        Historique
    </a>
@else
    <a href="{{ route('diplomes.show', $diplome) }}" class="btn btn-sm btn-outline-secondary mb-1">
        Historique
    </a>
@endif

@if ($context === 'agent_scolarite')
    @if ($diplome->statut_actuel === DiplomeStatut::RENVOYE_CORRECTION)
        @include('diplomes.partials.datatable-transition-form', ['diplome' => $diplome, 'action' => 'corriger', 'label' => 'Dossier corrigé reçu', 'variant' => 'btn-info'])
    @endif

    @if (in_array($diplome->statut_actuel, [DiplomeStatut::IMPORTE, DiplomeStatut::CORRIGE], true))
        @include('diplomes.partials.datatable-reject-form', ['diplome' => $diplome])
        @include('diplomes.partials.datatable-transition-form', ['diplome' => $diplome, 'action' => 'verifier_etablissement', 'label' => 'Vérifier', 'variant' => 'btn-success'])
    @endif

    @if ($diplome->statut_actuel === DiplomeStatut::VERIFIE_ETABLISSEMENT)
        @include('diplomes.partials.datatable-transition-form', ['diplome' => $diplome, 'action' => 'transmettre_doyen', 'label' => 'Transmettre au doyen', 'variant' => 'btn-primary'])
    @endif

    @if ($diplome->statut_actuel === DiplomeStatut::ENVOYE_SCOLARITE)
        @include('diplomes.partials.datatable-transition-form', ['diplome' => $diplome, 'action' => 'rendre_disponible', 'label' => 'Rendre disponible', 'variant' => 'btn-success', 'confirm' => 'Confirmer la mise à disposition du diplôme ?'])
    @endif

    @if ($diplome->statut_actuel === DiplomeStatut::PRET_RETRAIT)
        @include('diplomes.partials.datatable-transition-form', ['diplome' => $diplome, 'action' => 'remettre_etudiant', 'label' => 'Remettre à l\'étudiant', 'variant' => 'btn-dark', 'confirm' => 'Confirmer la remise du diplôme à l\'étudiant ?'])
    @endif
@endif

@if ($context === 'doyen')
    @if ($diplome->statut_actuel === DiplomeStatut::ENVOYE_DOYEN)
        @include('diplomes.partials.datatable-reject-form', ['diplome' => $diplome])
        @include('diplomes.partials.datatable-transition-form', ['diplome' => $diplome, 'action' => 'signer_doyen', 'label' => 'Signé', 'variant' => 'btn-success'])
    @endif

    @if ($diplome->statut_actuel === DiplomeStatut::SIGNE_DOYEN)
        @include('diplomes.partials.datatable-transition-form', ['diplome' => $diplome, 'action' => 'transmettre_presidence', 'label' => 'Transmettre à la présidence', 'variant' => 'btn-primary'])
    @endif
@endif

@if ($context === 'agent_presidence')
    @if ($diplome->statut_actuel === DiplomeStatut::ENVOYE_PRESIDENCE)
        @include('diplomes.partials.datatable-transition-form', ['diplome' => $diplome, 'action' => 'recevoir_presidence', 'label' => 'Diplôme reçu', 'variant' => 'btn-info'])
    @endif

    @if ($diplome->statut_actuel === DiplomeStatut::RECEPTIONNE_PRESIDENCE)
        @include('diplomes.partials.datatable-reject-form', ['diplome' => $diplome])
        @include('diplomes.partials.datatable-transition-form', ['diplome' => $diplome, 'action' => 'verifier_presidence', 'label' => 'Vérifier', 'variant' => 'btn-success'])
    @endif

    @if ($diplome->statut_actuel === DiplomeStatut::SIGNE_PRESIDENT && $diplome->transmis_par_president_at)
        @include('diplomes.partials.datatable-transition-form', ['diplome' => $diplome, 'action' => 'envoyer_scolarite', 'label' => 'Envoyer à l\'établissement', 'variant' => 'btn-primary', 'confirm' => 'Confirmer l\'envoi définitif à l\'établissement ?'])
    @endif
@endif

@if ($context === 'president')
    @if ($diplome->statut_actuel === DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT)
        @include('diplomes.partials.datatable-transition-form', ['diplome' => $diplome, 'action' => 'signer_president', 'label' => 'Signé', 'variant' => 'btn-success'])
    @endif

    @if ($diplome->statut_actuel === DiplomeStatut::SIGNE_PRESIDENT && ! $diplome->transmis_par_president_at)
        @include('diplomes.partials.datatable-transition-form', ['diplome' => $diplome, 'action' => 'transmettre_agent_presidence', 'label' => 'Transmettre à l\'agent', 'variant' => 'btn-primary'])
    @endif
@endif
