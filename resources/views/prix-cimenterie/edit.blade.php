@extends('layouts.app')

@section('title', 'Modifier le prix cimenterie')

@section('content')

<x-page-header titre="Modifier le prix cimenterie"
               :sous-titre="$prix->libelle_type.' · applicable à partir du '.$prix->date_application->format('d/m/Y')"
               :fil="['Prix cimenterie' => route('prix-cimenterie.index'), 'Modifier' => null]" />

<div class="row">
    <div class="col-12 col-lg-6">
        <div class="card">
            <div class="card-body">
                <x-form.errors />
                @include('prix-cimenterie._form', ['action' => route('prix-cimenterie.update', $prix)])
            </div>
        </div>
    </div>
</div>

@endsection
