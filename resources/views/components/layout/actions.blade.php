{{-- Barra de ações com alvos de 44px. align: end, start. sticky prende no rodapé da área com rolagem. --}}
@props(['align' => 'end', 'sticky' => false, 'as' => 'div'])
@php
    \App\Support\LayoutProps::assertTag($as);
    \App\Support\LayoutProps::assert('align', $align, ['end', 'start']);
@endphp
<{{ $as }} {{ $attributes->class(['uwata-l-actions', 'uwata-l-actions--start' => $align === 'start', 'uwata-l-actions--sticky' => $sticky]) }}>
    {{ $slot }}
</{{ $as }}>
