@extends('layouts.guest')

@section('title', $titre)

@section('content')
<div class="card border-0 shadow-sm text-center">
    <div class="card-body p-5">
        <div class="display-5 fw-bold text-primary mb-2">{{ $code }}</div>
        <h1 class="h5">{{ $titre }}</h1>
        <p class="text-secondary">{{ $message }}</p>
        <div class="d-flex gap-2 justify-content-center flex-wrap">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" class="btn btn-light">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Retour
            </a>
            <a href="{{ url('/') }}" class="btn btn-primary">Accueil</a>
        </div>
    </div>
</div>
@endsection
