{{-- Linha que quebra (botões, chips, metadados). justify: start, between, end. --}}
@props(['gap' => 'sm', 'justify' => 'start', 'as' => 'div'])
@php
    \App\Support\LayoutProps::assertTag($as);
    \App\Support\LayoutProps::assertGap($gap);
    \App\Support\LayoutProps::assert('justify', $justify, ['start', 'between', 'end']);
@endphp
<{{ $as }} {{ $attributes->class(['uwata-l-cluster', 'uwata-l-gap-'.$gap, 'uwata-l-cluster--'.$justify => $justify !== 'start']) }}>
    {{ $slot }}
</{{ $as }}>
