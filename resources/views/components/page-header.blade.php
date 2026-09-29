@props(['titre', 'sousTitre' => null, 'fil' => []])

<div class="page-header d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3">
    <div>
        @if($fil)
            <nav aria-label="Fil d'Ariane">
                <ol class="breadcrumb">
                    @foreach($fil as $libelle => $lien)
                        @if($lien)
                            <li class="breadcrumb-item"><a href="{{ $lien }}">{{ $libelle }}</a></li>
                        @else
                            <li class="breadcrumb-item active" aria-current="page">{{ $libelle }}</li>
                        @endif
                    @endforeach
                </ol>
            </nav>
        @endif
        <h1>{{ $titre }}</h1>
        @if($sousTitre)
            <p class="page-subtitle">{{ $sousTitre }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="d-flex flex-wrap gap-2 no-print">
            {{ $actions }}
        </div>
    @endisset
</div>
