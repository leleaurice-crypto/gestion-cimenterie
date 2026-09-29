@extends('layouts.app')

@section('title', 'Mon profil')

@section('content')

<x-page-header titre="Mon profil" :fil="['Mon profil' => null]" />

<div class="row g-4">
    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h2 class="card-title-sm"><i class="bi bi-person" aria-hidden="true"></i> Informations</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('profil.update') }}" novalidate>
                    @csrf
                    @method('PUT')
                    <x-form.input name="name" label="Nom" required :value="$user->name" autocomplete="name" />
                    <x-form.input name="email" type="email" label="Adresse e-mail" required :value="$user->email" autocomplete="email" />
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h2 class="card-title-sm"><i class="bi bi-shield-lock" aria-hidden="true"></i> Mot de passe</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('profil.password') }}" novalidate>
                    @csrf
                    @method('PUT')
                    @php $erreursMdp = $errors->getBag('motDePasse'); @endphp

                    @foreach(['current_password' => ['Mot de passe actuel', 'current-password'], 'password' => ['Nouveau mot de passe', 'new-password'], 'password_confirmation' => ['Confirmer le nouveau mot de passe', 'new-password']] as $champ => [$libelle, $auto])
                        <div class="mb-3">
                            <label for="{{ $champ }}" class="form-label required">{{ $libelle }}</label>
                            <input type="password" id="{{ $champ }}" name="{{ $champ }}" autocomplete="{{ $auto }}" required
                                   class="form-control {{ $erreursMdp->has($champ) ? 'is-invalid' : '' }}">
                            @if($erreursMdp->has($champ))
                                <div class="invalid-feedback">{{ $erreursMdp->first($champ) }}</div>
                            @elseif($champ === 'password')
                                <div class="form-text">8 caractères minimum.</div>
                            @endif
                        </div>
                    @endforeach

                    <button type="submit" class="btn btn-primary">Changer le mot de passe</button>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection
