{{-- Selo de status (#127): tom semântico e tamanho da escala (sm 20px, md 24px).
     tone: neutral, success, warning, danger, info ou muted. as="a" com href para selo que leva a algum lugar. --}}
@props(['tone' => 'neutral','size' => 'sm','as' => 'span'])
@php
    if (! in_array($tone, ['neutral','success','warning','danger','info','muted'], true)) {
        throw new \InvalidArgumentException("x-ui.badge: tone inválido [{$tone}].");
    }
    if (! in_array($size, ['sm','md'], true)) {
        throw new \InvalidArgumentException("x-ui.badge: size deve ser sm ou md.");
    }
    if (! in_array($as, ['span','a'], true)) {
        throw new \InvalidArgumentException('x-ui.badge: as deve ser span ou a.');
    }
@endphp
<{{ $as }} {{ $attributes->class(['uwata-badge', 'uwata-badge--'.$tone => $tone !== 'neutral', 'uwata-badge--md' => $size === 'md']) }}>{{ $slot }}</{{ $as }}>
