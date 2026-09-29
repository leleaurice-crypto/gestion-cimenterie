<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@hasSection('title')@yield('title') · @endif Gestion Cimenterie</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    @include('layouts.partials.pwa')
</head>
<body>
<main class="auth-page">
    <div class="auth-card">
        <div class="text-center mb-4">
            <span class="d-inline-grid rounded-3 text-white fs-3 mb-3"
                  style="width:56px;height:56px;place-items:center;background:linear-gradient(135deg,#c8791a,#a86312)" aria-hidden="true">
                <i class="bi bi-buildings"></i>
            </span>
            <div class="fw-bold fs-5">Gestion Cimenterie</div>
            <div class="text-secondary small">Suivi commercial et logistique</div>
        </div>

        @yield('content')
    </div>
</main>

@include('layouts.partials.flash')
</body>
</html>
