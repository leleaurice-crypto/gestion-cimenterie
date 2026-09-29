@props(['montant', 'devise' => true])
<span {{ $attributes->merge(['class' => 'tabular-nums text-nowrap']) }}>{{ format_fcfa($montant, $devise) }}</span>
