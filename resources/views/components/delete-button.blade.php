@props([
    'action',
    'message',
    'titre' => 'Confirmer la suppression',
    'libelle' => null,
    'bouton' => 'Supprimer',
])

<form method="POST" action="{{ $action }}" class="d-inline">
    @csrf
    @method('DELETE')
    <button type="submit"
            {{ $attributes->merge(['class' => $libelle ? 'btn btn-outline-danger' : 'btn btn-sm btn-light btn-icon text-danger']) }}
            data-confirm="{{ $message }}"
            data-confirm-title="{{ $titre }}"
            data-confirm-button="{{ $bouton }}"
            @unless($libelle) aria-label="Supprimer" title="Supprimer" @endunless>
        <i class="bi bi-trash3" aria-hidden="true"></i>@if($libelle)<span class="ms-1">{{ $libelle }}</span>@endif
    </button>
</form>
