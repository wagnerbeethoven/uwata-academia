{{-- Bloco recolhível (#128): resumo com título, texto secundário (meta) e contagem; conteúdo no slot.
     summary e meta: prop com texto puro ou slot com Blade. count: número no selo (null esconde).
     open: começa aberto. flush: sem caixa, só divisória no topo (dentro de cartão ou lista).
     content-class: classe do bloco de conteúdo (ex.: uwata-l-stack para campos de formulário). --}}
@props(['summary' => null,'meta' => null,'count' => null,'open' => false,'flush' => false,'contentClass' => null])
@php
    $has = fn ($value) => $value instanceof \Illuminate\View\ComponentSlot ? $value->hasActualContent() : filled($value);
@endphp
<details {{ $attributes->class(['uwata-disclosure', 'uwata-disclosure--flush' => $flush]) }} @if($open) open @endif>
    <summary>
        <span class="uwata-disclosure__text">
            <span class="uwata-disclosure__title">{{ $summary }}</span>
            @if($has($meta))<span class="uwata-disclosure__meta">{{ $meta }}</span>@endif
        </span>
        @if($count !== null)<x-ui.badge>{{ $count }}</x-ui.badge>@endif
    </summary>
    <div @class(['uwata-disclosure__content', $contentClass])>{{ $slot }}</div>
</details>
