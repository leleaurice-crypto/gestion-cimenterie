<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif Gestion Cimenterie</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    @include('layouts.partials.pwa')
</head>
<body>

<a href="#contenu" class="skip-link">Aller au contenu</a>

@include('layouts.partials.sidebar')

<div class="app-main">
    @include('layouts.partials.topbar')

    <main id="contenu" class="app-content" tabindex="-1">
        @if($clotureCourante?->statut === \App\Models\Cloture::CLOTUREE)
            <div class="alert alert-secondary d-flex gap-2 align-items-center no-print" role="status">
                <i class="bi bi-lock-fill" aria-hidden="true"></i>
                <div><strong>{{ $periodeCourante->libelle }} est clôturé</strong> depuis le {{ $clotureCourante->cloturee_le?->format('d/m/Y') }} :
                    toutes ses opérations sont consultables, aucune modification n'est possible.</div>
            </div>
        @endif
        @yield('content')
    </main>
</div>

@include('layouts.partials.flash')
@include('layouts.partials.confirm-modal')

@stack('scripts')
</body>
</html>
