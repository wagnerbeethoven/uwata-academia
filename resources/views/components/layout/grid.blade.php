{{-- Quantas colunas couberem. min: xs (7rem, indicadores), sm (12rem), base (16rem), lg (22rem). --}}
@props(['gap' => 'base', 'min' => 'base', 'as' => 'div'])
@php
    \App\Support\LayoutProps::assertTag($as);
    \App\Support\LayoutProps::assertGap($gap);
    \App\Support\LayoutProps::assert('min', $min, ['xs', 'sm', 'base', 'lg']);
@endphp
<{{ $as }} {{ $attributes->class(['uwata-l-grid', 'uwata-l-gap-'.$gap, 'uwata-l-grid--'.$min => $min !== 'base']) }}>
    {{ $slot }}
</{{ $as }}>
