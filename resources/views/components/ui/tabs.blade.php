{{-- Abas (#126). Navegação entre páginas (padrão): <nav> com links e aria-current.
     Painéis na mesma página (panels): role="tablist" com setas, Home e End (tabKeys).
     fill: abas dividem a largura toda. variant: line (padrão) ou pill (visual novo).
     Itens: <x-ui.tab>. Guia: docs/design/layout.md. --}}
@props([
    'label',
    'panels' => false,
    'fill' => false,
    'variant' => 'line',
])
@php
    \App\Support\LayoutProps::assert('variant', $variant, ['line', 'pill']);
    $classes = ['uwata-tabs', 'uwata-tabs--fill' => $fill, 'uwata-tabs--pill' => $variant === 'pill'];
@endphp
@if($panels)
<div role="tablist" aria-label="{{ $label }}" x-data="tabKeys" @keydown="move($event)" {{ $attributes->class($classes) }}>{{ $slot }}</div>
@else
<nav aria-label="{{ $label }}" {{ $attributes->class($classes) }}>{{ $slot }}</nav>
@endif
