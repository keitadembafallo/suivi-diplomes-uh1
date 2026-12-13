@props(['title' => null])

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
        <link rel="stylesheet" href="{{ asset('assets/css/custom.css') }}?v={{ filemtime(public_path('assets/css/custom.css')) }}">
        @stack('styles')
        @vite('resources/js/app.js')
    </head>
    <body>
        <div id="app">
            <div class="main-wrapper main-wrapper-1">
                <div class="navbar-bg"></div>
                <nav class="navbar navbar-expand-lg main-navbar sticky">
                    <div class="form-inline mr-auto">
                        <ul class="navbar-nav mr-3">
                            <li>
                                <a href="#" data-toggle="sidebar" class="nav-link nav-link-lg collapse-btn">
                                    <i data-feather="align-justify"></i>
                                </a>
                            </li>
                        </ul>
                    </div>
                    <ul class="navbar-nav navbar-right">
                        <li class="dropdown">
                            <a href="#" data-toggle="dropdown" class="nav-link dropdown-toggle nav-link-lg nav-link-user">
                                <img alt="image" src="{{ asset(Auth::user()->profileAvatarPath()) }}" class="user-img-radious-style d-block mx-auto">
                                <span class="text-dark d-sm-none d-lg-inline-block">{{ Auth::user()->firstname ? Auth::user()->firstname . ' ' . Auth::user()->name : (Auth::user()->name ?? 'Utilisateur') }}</span>
                            </a>
                            <div class="dropdown-menu dropdown-menu-right pullDown">
                                <a href="{{ route('profile.edit') }}" class="dropdown-item has-icon">
                                    <i class="far fa-user"></i> Profil
                                </a>
                                <div class="dropdown-divider"></div>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item has-icon text-danger border-0 bg-transparent w-100 text-left">
                                        <i class="fas fa-sign-out-alt"></i> Déconnexion
                                    </button>
                                </form>
                            </div>
                        </li>
                    </ul>
                </nav>

                <div class="main-sidebar sidebar-style-2">
                    <aside id="sidebar-wrapper">
                        <div class="sidebar-brand">
                            <a href="{{ route('dashboard') }}">
                                <img
                                    src="{{ asset('assets/img/logo_uh1.png') }}"
                                    alt="Logo UH1"
                                    class="sidebar-brand-logo sidebar-brand-logo-full"
                                >
                                <img
                                    src="{{ asset('assets/img/petit_logo_uh1.png') }}"
                                    alt="Logo UH1"
                                    class="sidebar-brand-logo sidebar-brand-logo-mini"
                                >
                            </a>
                        </div>
                        <ul class="sidebar-menu">
                            <li class="menu-header">Menu</li>
                            <li class="{{ request()->routeIs('dashboard') || (request()->routeIs('role.*') && ! request()->routeIs('role.*.gestion*')) ? 'active' : '' }}">
                                <a href="{{ route('dashboard') }}" class="nav-link">
                                    <i data-feather="home"></i><span>Tableau de bord</span>
                                </a>
                            </li>
                            @if (in_array(Auth::user()->role, ['agent_scolarite', 'doyen', 'agent_presidence', 'president'], true))
                                @php
                                    $gestionRoute = match (Auth::user()->role) {
                                        'agent_scolarite' => 'role.agent-scolarite.gestion',
                                        'doyen' => 'role.doyen.gestion',
                                        'agent_presidence' => 'role.agent-presidence.gestion',
                                        'president' => 'role.president.gestion',
                                    };
                                @endphp
                                <li class="{{ request()->routeIs($gestionRoute) || request()->routeIs($gestionRoute.'.*') ? 'active' : '' }}">
                                    <a href="{{ route($gestionRoute) }}" class="nav-link">
                                        <i data-feather="briefcase"></i><span>Gestion</span>
                                    </a>
                                </li>
                            @endif
                            @if (Auth::user()->role === 'supadmyn')
                                <li class="{{ request()->routeIs('admin.diplomes.index') ? 'active' : '' }}">
                                    <a href="{{ route('admin.diplomes.index') }}" class="nav-link">
                                        <i data-feather="award"></i><span>Diplômes</span>
                                    </a>
                                </li>
                                <li class="{{ request()->routeIs('admin.diplome-import.*') || request()->routeIs('admin.etudiant-import.*') ? 'active' : '' }}">
                                    <a href="{{ route('admin.diplome-import.index') }}" class="nav-link">
                                        <i data-feather="upload-cloud"></i><span>Import Excel/CSV</span>
                                    </a>
                                </li>
                                <li class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                                    <a href="{{ route('admin.users.index') }}" class="nav-link">
                                        <i data-feather="users"></i><span>Utilisateurs</span>
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </aside>
                </div>

                <div class="main-content">
                    <section class="section">
                        @isset($header)
                            <div class="section-header">
                                {{ $header }}
                            </div>
                        @endisset

                        {{ $slot }}
                    </section>
                </div>
            </div>
        </div>

        @stack('modals')

        <script src="{{ asset('assets/js/app.min.js') }}"></script>
        <script src="{{ asset('assets/js/scripts.js') }}"></script>
        <script src="{{ asset('assets/js/custom.js') }}"></script>
        @stack('scripts')
    </body>
</html>
