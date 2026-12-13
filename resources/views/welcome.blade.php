<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

            @include('partials.page-meta', ['pageTitle' => 'Accueil'])

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite('resources/js/app.js')
        @endif
        
    <link rel="stylesheet" href="{{ asset('css/welcomestyle.css') }}?v={{ filemtime(public_path('css/welcomestyle.css')) }}">
    </head>
    <body>
        <div class="page">
            <header class="shell topbar">
                <div class="brand" aria-label="Accueil">
                    <img src="{{ asset('assets/img/logo_uh1.png') }}" alt="Logo UH1" class="brand-mark">
                    <span>Gestion et suivi des diplômes</span>
                </div>

                @if (Route::has('login'))
                    <nav class="nav" aria-label="Navigation principale">
                        @auth
                            <a href="{{ url('/dashboard') }}" class="nav-link primary">Mon Compte</a>
                        @else
                            <a href="{{ route('login') }}" class="nav-link primary">Se connecter</a>
                        @endauth
                    </nav>
                @endif
            </header>

            @if (session('status'))
                <div class="shell welcome-alert" role="status">
                    {{ session('status') }}
                </div>
            @endif

            <main class="shell">
                <section class="hero" aria-labelledby="welcome-title">
                    <div>
                        <div class="eyebrow">
                            <span class="eyebrow-dot"></span>
                            Plateforme de gestion et suivi des diplômes de l'UH1
                        </div> <br> <br>
                        
                        <h1 id="welcome-title">Suivi du cycle de validation des diplômes universitaires</h1>
                        <br>
                        <p class="lead">
                            L'application accompagne les diplômes depuis leur import initial jusqu'à leur remise à
                            l'étudiant, en coordonnant la scolarité, le doyen, la présidence, le président et le
                            super administrateur autour d'un workflow tracé.
                        </p>

                        
                    </div>

                    <div class="diploma-board" aria-label="Aperçu de suivi de diplôme">
                        <div class="document">
                            <div class="document-top">
                                <div>
                                    <strong>Université Hassan 1er</strong>
                                    <div class="doc-line short"></div>
                                </div>
                                <div class="seal">UH1</div>
                            </div>

                            <div class="doc-title">Diplôme suivi</div>
                            <div class="doc-line"></div>
                            <div class="doc-line"></div>
                            <div class="doc-line short"></div>
                        </div>

                        <div class="status-panel">
                            <div class="status-row">
                                <span>Import des données</span>
                                <span class="badge">Tracé</span>
                            </div>
                            <div class="status-row">
                                <span>Vérification et signatures</span>
                                <span class="badge">Workflow</span>
                            </div>
                            <div class="status-row">
                                <span>Retrait par l'étudiant</span>
                                <span class="badge">Final</span>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="features" aria-label="Fonctionnalites principales">
                    <article class="feature">
                        <span class="feature-number">01</span>
                        <h2>Workflow des diplômes</h2>
                        <p>Chaque diplôme avance par statuts : import, vérification, signature, transmission, mise à disposition puis remise à l'étudiant.</p>
                    </article>

                    <article class="feature">
                        <span class="feature-number">02</span>
                        <h2>Espaces par rôle</h2>
                        <p>Étudiants, agents de scolarité, doyens, présidence, président et supadmyn disposent chacun d'un tableau de bord adapté.</p>
                    </article>

                    <article class="feature">
                        <span class="feature-number">03</span>
                        <h2>Données et traçabilité</h2>
                        <p>Les tableaux dynamiques, imports et exports Excel, notifications et historiques permettent un suivi administratif fiable.</p>
                    </article>
                </section>
            </main> </br>

            <footer class="welcome-footer">
                <div class="shell welcome-footer-inner">
                    <p>
                        © 2026 Made By KEITA Demba Fallo. Tous droits réservés.
                    </p>
                </div>
            </footer>
        </div>
    </body>
</html>
