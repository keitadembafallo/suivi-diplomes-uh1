@php
    $user = $etudiant->user;
    $fullName = trim(($user?->firstname ?? '').' '.($user?->name ?? '')) ?: $diplome->identite_etudiant;

    $identityFields = [
        'Nom complet' => $fullName,
        'Email' => $user?->email,
        'Telephone' => $user?->num_telephone,
        'CNE' => $etudiant->CNE,
        'CIN' => $etudiant->CIN,
        'Sexe' => $etudiant->sexe,
        'Situation familiale' => $etudiant->situation_familiale,
    ];

    $academicFields = [
        'Code Apogee' => $etudiant->code_apogee,
        'Filiere' => $etudiant->filiere,
        'Niveau actuel' => $etudiant->niveau_etude_actuel,
        'Date inscription' => $etudiant->date_inscription,
        'Diplome' => $diplome->type_diplome,
        'Specialite' => $diplome->specialite,
        'Annee obtention' => $diplome->annee_obtention,
        'Etablissement' => $diplome->etablissement?->nom,
    ];

    $birthFields = [
        'Date naissance' => $etudiant->date_naissance,
        'Pays naissance' => $etudiant->pays_naissance,
        'Nationalite' => $etudiant->nationalite,
        'Adresse' => $etudiant->adresse,
    ];

    $studentBadge = $etudiant->filiere ?: $etudiant->niveau_etude_actuel;
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="detail-page-header">
            <div class="detail-page-title">
                <h1>Details de l'etudiant</h1>
            </div>
            <a href="{{ $diplomeListUrl }}" class="btn btn-outline-secondary detail-back-button">
                <i class="fas fa-arrow-left mr-1"></i> Retour
            </a>
        </div>
    </x-slot>

    <div class="section-body">
        <div class="card student-details-card">
            <div class="card-header student-details-header">
                <div>
                    <span class="student-details-kicker">Fiche etudiant</span>
                    <div class="student-details-title">
                        <h4>{{ $fullName }}</h4>
                        @if ($studentBadge)
                            <span class="student-details-badge">{{ $studentBadge }}</span>
                        @endif
                    </div>
                    <span class="student-details-code">Code Apogee : {{ $etudiant->code_apogee }}</span>
                </div>
                <div class="card-header-action">
                    <a href="{{ route('diplomes.show', $diplome) }}" class="btn btn-sm btn-outline-primary">Historique</a>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-lg-4 col-md-6 col-12 mb-4 mb-lg-0">
                        <section class="student-info-section">
                            <h6>Identite</h6>
                            @foreach ($identityFields as $label => $value)
                                <div class="student-info-row">
                                    <span>{{ $label }}</span>
                                    <strong>{{ filled($value) ? $value : 'Non renseigne' }}</strong>
                                </div>
                            @endforeach
                        </section>
                    </div>

                    <div class="col-lg-4 col-md-6 col-12 mb-4 mb-lg-0">
                        <section class="student-info-section">
                            <h6>Parcours</h6>
                            @foreach ($academicFields as $label => $value)
                                <div class="student-info-row">
                                    <span>{{ $label }}</span>
                                    <strong>{{ filled($value) ? $value : 'Non renseigne' }}</strong>
                                </div>
                            @endforeach
                        </section>
                    </div>

                    <div class="col-lg-4 col-12">
                        <section class="student-info-section">
                            <h6>Naissance et contact</h6>
                            @foreach ($birthFields as $label => $value)
                                <div class="student-info-row">
                                    <span>{{ $label }}</span>
                                    <strong>{{ filled($value) ? $value : 'Non renseigne' }}</strong>
                                </div>
                            @endforeach
                        </section>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
