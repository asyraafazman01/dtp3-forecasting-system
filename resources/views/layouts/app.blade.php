<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>@yield('title', 'DTP3 System')</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @stack('styles')

    {{-- Bootstrap 5 --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            background-color: #050816;
            color: #e5e7eb;
        }
        .navbar-dark {
            background: radial-gradient(circle at top left, #1d4ed8, #020617);
        }
        .card {
            background-color: #020617;
            border: 1px solid #1f2937;
            color: #e5e7eb;
        }
        .table {
            color: #e5e7eb;
        }
        .table thead {
            background-color: #111827;
        }
        .btn-primary {
            background: linear-gradient(90deg, #2563eb, #0891b2);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(90deg, #1d4ed8, #0e7490);
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="{{ route('dashboard') }}">
            DTP3 System
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                data-bs-target="#mainNav" aria-controls="mainNav"
                aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto">
                @auth
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"
                           href="{{ route('dashboard') }}">
                            Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('simulator*') ? 'active' : '' }}"
                           href="{{ route('simulator') }}">
                            Risk Simulator
                        </a>
                    </li>
                @endauth
            </ul>

            <div class="d-flex align-items-center">
                @auth
                    <span class="me-3 small">
                        {{ Auth::user()->name ?? 'User' }}
                    </span>

                    {{-- LOGOUT BUTTON --}}
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-outline-light btn-sm">
                            Logout
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline-light btn-sm me-2">
                        Login
                    </a>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-sm">
                        Register
                    </a>
                @endauth
            </div>
        </div>
    </div>
</nav>

@yield('content')

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

{{-- stacked extra scripts from pages --}}
@stack('scripts')
</body>
</html>