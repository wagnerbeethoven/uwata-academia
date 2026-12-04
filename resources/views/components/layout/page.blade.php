{{-- Página do app (épico #113): largura máxima e respiro. width: wide (1440), medium (1080), narrow (720). --}}
@props(['width' => 'wide', 'as' => 'div'])
@php
    \App\Support\LayoutProps::assertTag($as);
    \App\Support\LayoutProps::assert('width', $width, ['wide', 'medium', 'narrow']);
@endphp
<{{ $as }} {{ $attributes->class(['uwata-l-page', 'uwata-l-page--'.$width => $width !== 'wide']) }}>
    {{ $slot }}
</{{ $as }}>
