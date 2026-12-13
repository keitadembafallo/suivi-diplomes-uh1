@props(['title' => null])

@php
    $integratedCardHeader = filter_var($attributes->get('integrated-card-header', false), FILTER_VALIDATE_BOOLEAN);
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @include('partials.page-meta', ['pageTitle' => $title])

        <link rel="stylesheet" href="{{ asset('assets/css/app.min.css') }}">
        <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
        <link rel="stylesheet" href="{{ asset('assets/css/components.css') }}">
        @vite('resources/js/app.js')
        <link rel="stylesheet" href="{{ asset('assets/css/custom.css') }}?v={{ filemtime(public_path('assets/css/custom.css')) }}">
    </head>
    <body>
        <div class="loader"></div>
        <div id="app">
            <section class="section guest-split">
                <div class="container-fluid p-0">
                    <div class="row no-gutters min-vh-100">
                        <div class="col-md-6 guest-split-image-panel">
                            <img
                                src="{{ asset('assets/img/image-gallery/img_conn.png') }}"
                                alt="Gestion des diplômes"
                                class="guest-split-image"
                            >
                        </div>
                        <div class="col-12 col-md-6 d-flex align-items-center justify-content-center guest-form-panel">
                            <div class="guest-form-wrapper">
                                @unless ($integratedCardHeader)
                                    <div class="guest-login-heading">
                                        <img
                                            src="{{ asset('assets/img/logo_uh1.png') }}"
                                            alt="Logo UH1"
                                            class="guest-login-logo"
                                        >
                                        <a href="{{ url('/') }}">Plateforme de gestion et suivi de diplômes de l'UH1</a>
                                        <div class="guest-login-rule" aria-hidden="true"></div>
                                        <h1>Connexion</h1>
                                    </div>
                                @endunless
                                <div class="card card-primary {{ $integratedCardHeader ? 'guest-login-card-integrated' : '' }}">
                                    <div class="card-body">
                                        @if ($integratedCardHeader)
                                            <div class="guest-login-heading guest-login-heading-integrated">
                                                <img
                                                    src="{{ asset('assets/img/logo_uh1.png') }}"
                                                    alt="Logo UH1"
                                                    class="guest-login-logo"
                                                >
                                                <a href="{{ url('/') }}">Plateforme de gestion et suivi de diplômes de l'UH1</a>
                                                <div class="guest-login-rule" aria-hidden="true"></div>
                                                <h1>Connexion</h1>
                                            </div>
                                        @endif

                                        {{ $slot }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <script src="{{ asset('assets/js/app.min.js') }}"></script>
        <script src="{{ asset('assets/js/scripts.js') }}"></script>
        <script src="{{ asset('assets/js/custom.js') }}"></script>
    </body>
</html>
