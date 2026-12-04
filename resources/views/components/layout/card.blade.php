{{-- Superfície com borda. tone: default, muted. flush tira o respiro interno (listas). --}}
@props(['tone' => 'default', 'flush' => false, 'as' => 'section'])
@php
    \App\Support\LayoutProps::assertTag($as);
    \App\Support\LayoutProps::assert('tone', $tone, ['default', 'muted']);
@endphp
<{{ $as }} {{ $attributes->class(['uwata-l-card', 'uwata-l-card--muted' => $tone === 'muted', 'uwata-l-card--flush' => $flush]) }}>
    {{ $slot }}
</{{ $as }}>
