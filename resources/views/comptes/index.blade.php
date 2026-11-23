@extends('layouts.app')

@section('title', 'Comptes')

@section('content')

<x-page-header titre="Comptes des commerciaux"
               sous-titre="Chaque commercial se connecte avec son e-mail et son mot de passe, et ne voit que ses propres ventes."
               :fil="['Comptes' => null]">
    <x-slot:actions>
        <a href="{{ route('comptes.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1" aria-hidden="true"></i> Nouveau compte</a>
    </x-slot:actions>
</x-page-header>

<div class="card">
    <div class="table-responsive">
        <table class="table table-app table-hover table-cards align-middle">
            <thead>
                <tr>
                    <th scope="col">Nom</th>
                    <th scope="col">E-mail</th>
                    <th scope="col">Rôle</th>
                    <th scope="col">Statut</th>
                    <th scope="col">Créé le</th>
                    <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach($comptes as $compte)
                    <tr>
                        <td class="td-primary fw-semibold">
                            {{ $compte->name }}
                            @if($compte->is(auth()->user()))
                                <span class="badge text-bg-light ms-1">Vous</span>
                            @endif
                        </td>
                        <td data-label="E-mail">{{ $compte->email }}</td>
                        <td data-label="Rôle">
                            {{ $compte->is_admin ? 'Administrateur' : 'Commercial' }}
                            <div class="small text-secondary">{{ $compte->voit_commissions ? 'Voit les commissions' : 'Sans commissions' }}</div>
                        </td>
                        <td data-label="Statut">
                            @if($compte->actif)
                                <span class="badge-statut statut-payee"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>Actif</span>
                            @else
                                <span class="badge-statut statut-impayee"><i class="bi bi-slash-circle" aria-hidden="true"></i>Désactivé</span>
                            @endif
                        </td>
                        <td data-label="Créé le" class="text-secondary">{{ $compte->created_at?->format('d/m/Y') }}</td>
                        <td class="text-end">
                            <a href="{{ route('comptes.edit', $compte) }}" class="btn btn-sm btn-light btn-icon" aria-label="Modifier le compte de {{ $compte->name }}" title="Modifier">
                                <i class="bi bi-pencil" aria-hidden="true"></i>
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@endsection
