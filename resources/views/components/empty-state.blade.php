@props(['icone' => 'bi-inbox', 'titre'])

<div {{ $attributes->merge(['class' => 'empty-state']) }}>
    <div class="empty-state__icon" aria-hidden="true"><i class="bi {{ $icone }}"></i></div>
    <h3>{{ $titre }}</h3>
    @if(trim($slot))
        <p>{{ $slot }}</p>
    @endif
    {{ $action ?? '' }}
</div>
