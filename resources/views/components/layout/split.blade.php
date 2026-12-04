{{-- Conteúdo + coluna lateral (slot aside); a lateral desce quando falta espaço. --}}
@props(['gap' => 'lg', 'as' => 'div'])
@php
    \App\Support\LayoutProps::assertTag($as);
    \App\Support\LayoutProps::assertGap($gap);
@endphp
<{{ $as }} {{ $attributes->class(['uwata-l-split', 'uwata-l-gap-'.$gap]) }}>
    <div class="uwata-l-split__main">{{ $slot }}</div>
    @if(($aside ?? null) instanceof \Illuminate\View\ComponentSlot)
        <aside {{ $aside->attributes->class('uwata-l-split__aside') }}>{{ $aside }}</aside>
    @endif
</{{ $as }}>
