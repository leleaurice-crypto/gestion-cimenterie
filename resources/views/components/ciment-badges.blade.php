@props(['commande'])

<span class="d-inline-flex gap-1 flex-wrap">
    @if($commande->ciment32)
        <span class="badge-ciment ciment-32" title="CPJ 32.5">32.5</span>
    @endif
    @if($commande->ciment42)
        <span class="badge-ciment ciment-42" title="CPJ 42.5">42.5</span>
    @endif
</span>
