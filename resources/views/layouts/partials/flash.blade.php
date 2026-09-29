@php
    $types = [
        'success' => ['icone' => 'bi-check-circle-fill', 'couleur' => 'success', 'titre' => 'Succès'],
        'error' => ['icone' => 'bi-x-circle-fill', 'couleur' => 'danger', 'titre' => 'Erreur'],
        'warning' => ['icone' => 'bi-exclamation-triangle-fill', 'couleur' => 'warning', 'titre' => 'Attention'],
        'info' => ['icone' => 'bi-info-circle-fill', 'couleur' => 'info', 'titre' => 'Information'],
    ];
@endphp

<div class="toast-container position-fixed top-0 end-0 p-3" aria-live="polite" aria-atomic="true">
    @foreach($types as $cle => $type)
        @if(session($cle))
            <div class="toast border-0 shadow" role="{{ $cle === 'error' ? 'alert' : 'status' }}"
                 data-bs-delay="{{ $cle === 'error' ? 8000 : 5000 }}">
                <div class="toast-body d-flex gap-2 align-items-start">
                    <i class="bi {{ $type['icone'] }} text-{{ $type['couleur'] }} fs-5" aria-hidden="true"></i>
                    <div class="flex-grow-1">
                        <div class="fw-semibold">{{ $type['titre'] }}</div>
                        <div class="small">{{ session($cle) }}</div>
                    </div>
                    <button type="button" class="btn-close btn-sm" data-bs-dismiss="toast" aria-label="Fermer"></button>
                </div>
            </div>
        @endif
    @endforeach

    @if(isset($errors) && $errors->any())
        <div class="toast border-0 shadow" role="alert" data-bs-delay="8000">
            <div class="toast-body d-flex gap-2 align-items-start">
                <i class="bi bi-exclamation-octagon-fill text-danger fs-5" aria-hidden="true"></i>
                <div class="flex-grow-1">
                    <div class="fw-semibold">Formulaire incomplet</div>
                    <div class="small">Corrigez {{ $errors->count() > 1 ? 'les '.$errors->count().' erreurs signalées' : 'l\'erreur signalée' }}.</div>
                </div>
                <button type="button" class="btn-close btn-sm" data-bs-dismiss="toast" aria-label="Fermer"></button>
            </div>
        </div>
    @endif
</div>
