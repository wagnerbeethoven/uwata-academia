{{-- Linha de lista: slot media, texto e slot actions; as ações descem quando não cabem.
     body-class: classe da tela no bloco de texto, para a tela ajustar o texto sem mirar .uwata-l-row__body. --}}
@props(['gap' => 'md', 'as' => 'div', 'bodyClass' => null])
@php
    \App\Support\LayoutProps::assertTag($as);
    \App\Support\LayoutProps::assertGap($gap);
@endphp
<{{ $as }} {{ $attributes->class(['uwata-l-row', 'uwata-l-gap-'.$gap]) }}>
    @if(($media ?? null) instanceof \Illuminate\View\ComponentSlot)
        <div {{ $media->attributes->class('uwata-l-row__media') }}>{{ $media }}</div>
    @endif
    <div class="uwata-l-row__body{{ $bodyClass ? ' '.$bodyClass : '' }}">{{ $slot }}</div>
    @if(($actions ?? null) instanceof \Illuminate\View\ComponentSlot)
        <div {{ $actions->attributes->class('uwata-l-row__actions') }}>{{ $actions }}</div>
    @endif
</{{ $as }}>
