<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Template CRUD Laravel')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="app-shell">
        <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
            <div class="container">
                <a class="navbar-brand fw-semibold" href="{{ route('home') }}">Template BaseApp</a>

                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Basculer la navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="mainNavbar">
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('bases.*') ? 'active' : '' }}" href="{{ route('bases.index') }}">Bases</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('bases.create') ? 'active' : '' }}" href="{{ route('bases.create') }}">Creer</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('bases.ajax') ? 'active' : '' }}" href="{{ route('bases.ajax') }}">Bases (AJAX)</a>
                        </li>
                    </ul>

                    <div class="d-flex align-items-center gap-2 text-white flex-wrap">
                        @auth
                            <span class="small opacity-75">Connecte: {{ auth()->user()->name }}</span>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="btn btn-outline-light btn-sm">Deconnexion</button>
                            </form>
                        @else
                            <a href="{{ route('login.form') }}" class="btn btn-outline-light btn-sm">Connexion</a>
                            <a href="{{ route('register.form') }}" class="btn btn-light btn-sm text-primary">Inscription</a>
                        @endauth
                    </div>
                </div>
            </div>
        </nav>

        <main class="py-4 py-lg-5">
            <div class="container">
                @include('partials.flash')
                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>