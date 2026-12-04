{{-- Estado vazio (#127): título opcional, texto no slot e uma ação opcional (slot action).
     boxed: bloco centralizado para lista ou grade inteira vazia; sem boxed, texto discreto em linha. --}}
@props([
    'title' => null,
    'boxed' => false,
    'as' => 'div',
])
@php
    if (! in_array($as, ['div', 'li', 'section'], true)) {
        throw new \InvalidArgumentException('x-ui.empty: as deve ser div, li ou section.');
    }
@endphp
<{{ $as }} {{ $attributes->class(['uwata-empty', 'uwata-empty--boxed' => $boxed]) }}>
    @if($title)<strong class="uwata-empty__title">{{ $title }}</strong>@endif
    @if($slot->isNotEmpty())<p class="uwata-empty__text">{{ $slot }}</p>@endif
    @if(isset($action) && $action->isNotEmpty())<div class="uwata-empty__action">{{ $action }}</div>@endif
</{{ $as }}>
