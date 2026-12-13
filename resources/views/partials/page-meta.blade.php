@php
    $appName = config('app.name', 'UH1_Diplomes');
    $appName = $appName === 'Laravel' ? 'UH1_Diplomes' : $appName;

    $routeTitles = [
        'login' => 'Connexion',
        'password.request' => 'Mot de passe oublié',
        'password.reset' => 'Réinitialiser le mot de passe',
        'password.confirm' => 'Confirmation du mot de passe',
        'verification.notice' => 'Vérification de l’email',
        'dashboard' => 'Tableau de bord',
        'role.etudiant' => 'Espace étudiant',
        'role.agent-scolarite' => 'Tableau de bord scolarité',
        'role.agent-scolarite.gestion' => 'Gestion des diplômes',
        'role.doyen' => 'Tableau de bord doyen',
        'role.doyen.gestion' => 'Validation des diplômes',
        'role.agent-presidence' => 'Tableau de bord présidence',
        'role.agent-presidence.gestion' => 'Gestion présidence',
        'role.agent-presidence.gestion.etablissement' => 'Diplômes par établissement',
        'role.president' => 'Tableau de bord président',
        'role.president.gestion' => 'Gestion président',
        'role.president.gestion.etablissement' => 'Diplômes par établissement',
        'role.supadmyn' => 'Tableau de bord administrateur',
        'role.fallback' => 'Espace utilisateur',
        'diplomes.etudiant.show' => 'Mon diplôme',
        'diplomes.show' => 'Historique du diplôme',
        'profile.edit' => 'Mon profil',
        'admin.diplomes.index' => 'Diplômes',
        'admin.diplome-import.*' => 'Import Excel/CSV',
        'admin.etudiant-import.*' => 'Import étudiants',
        'admin.users.index' => 'Utilisateurs',
        'admin.users.create' => 'Créer un utilisateur',
        'admin.users.edit' => 'Modifier un utilisateur',
        'admin.users.profile.edit' => 'Profil utilisateur',
    ];

    $currentTitle = $pageTitle ?? null;

    if (! $currentTitle) {
        foreach ($routeTitles as $routePattern => $title) {
            if (request()->routeIs($routePattern)) {
                $currentTitle = $title;
                break;
            }
        }
    }

    $currentTitle ??= request()->is('/') ? 'Accueil' : $appName;
    $browserTitle = $currentTitle === $appName ? $appName : "{$currentTitle} | {$appName}";
    $faviconPath = 'assets/img/petit_logo_uh1.png';
@endphp

<title>{{ $browserTitle }}</title>
<link rel="icon" type="image/png" href="{{ asset($faviconPath) }}?v={{ filemtime(public_path($faviconPath)) }}">
<link rel="shortcut icon" type="image/png" href="{{ asset($faviconPath) }}?v={{ filemtime(public_path($faviconPath)) }}">
