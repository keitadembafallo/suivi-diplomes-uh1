@php
    $etudiant = $diplome->etudiant;
    $user = $etudiant?->user;
    $nomEtudiant = trim(($user?->firstname ? $user->firstname.' ' : '').($user?->name ?? ''));
@endphp

<p>Bonjour{{ $nomEtudiant !== '' ? ' '.$nomEtudiant : '' }},</p>

<p>Nous vous informons que votre diplôme est prêt à être retiré.</p>

<p>
    <strong>Type de diplôme :</strong> {{ $diplome->type_diplome }}<br>
    <strong>Année d'obtention :</strong> {{ $diplome->annee_obtention }}<br>
    <strong>Établissement :</strong> {{ $diplome->etablissement?->nom ?? 'Non renseigne' }}<br>
    <strong>Numéro de diplôme :</strong> {{ $diplome->numero_diplome }}
    @if ($diplome->lieu_retrait)
        <br><strong>Lieu de retrait :</strong> {{ $diplome->lieu_retrait }}
    @endif
</p>

<p>Veuillez vous présenter auprès du service concerné pour effectuer le retrait.</p>

<p>Cordialement,<br>{{ $diplome->etablissement?->nom ?? 'Votre établissement' }}</p>
