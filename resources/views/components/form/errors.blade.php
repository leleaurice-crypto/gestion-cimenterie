@if($errors->any())
    <div class="alert alert-danger d-flex gap-2" role="alert">
        <i class="bi bi-exclamation-octagon-fill" aria-hidden="true"></i>
        <div>
            <strong>Le formulaire contient {{ $errors->count() > 1 ? $errors->count().' erreurs' : 'une erreur' }} :</strong>
            <ul class="mb-0 mt-1 ps-3 small">
                @foreach($errors->all() as $erreur)
                    <li>{{ $erreur }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
