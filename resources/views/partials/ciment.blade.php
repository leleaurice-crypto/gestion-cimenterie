@if($commande->ciment32 && $commande->ciment42)
    <span class="badge text-bg-info">32.5 + 42.5</span>
@elseif($commande->ciment32)
    <span class="badge text-bg-primary">32.5</span>
@elseif($commande->ciment42)
    <span class="badge text-bg-warning">42.5</span>
@endif
