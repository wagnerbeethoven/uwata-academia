{{-- Um embaixo do outro. gap: xs, sm, md, base, lg, xl. --}}
@props(['gap' => 'base', 'as' => 'div'])
@php
    \App\Support\LayoutProps::assertTag($as);
    \App\Support\LayoutProps::assertGap($gap);
@endphp
<{{ $as }} {{ $attributes->class(['uwata-l-stack', 'uwata-l-gap-'.$gap]) }}>
    {{ $slot }}
</{{ $as }}>
