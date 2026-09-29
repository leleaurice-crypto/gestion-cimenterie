@extends('layouts.guest')

@section('title', 'Connexion')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body p-4 p-sm-5">
        <h1 class="h4 mb-1">Connexion</h1>
        <p class="text-secondary small mb-4">Identifiez-vous pour accéder à l'application.</p>

        <form method="POST" action="{{ route('login.store') }}" novalidate>
            @csrf

            <x-form.input name="email" type="email" label="Adresse e-mail" required autofocus autocomplete="username" />

            <x-form.input name="password" type="password" label="Mot de passe" required autocomplete="current-password" />

            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" @checked(old('remember'))>
                <label class="form-check-label" for="remember">Rester connecté</label>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2" data-loading-text="Connexion…">
                <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i> Se connecter
            </button>
        </form>
    </div>
</div>
<p class="text-center text-secondary small mt-3">
    Pas de compte ? Demandez à l'administrateur de vous en créer un.
</p>
@endsection
