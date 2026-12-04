{{-- Grade de indicadores (#131): <dl> com <x-ui.stat> dentro. Quantos couberem; no celular, dois por linha, sem esconder nenhum.
     variant: plain (só número e rótulo) ou boxed (cada indicador numa superfície). --}}
@props(['variant' => 'plain'])
@php
    if (! in_array($variant, ['plain', 'boxed'], true)) {
        throw new \InvalidArgumentException('x-ui.stats: variant deve ser plain ou boxed.');
    }
@endphp
<x-layout.grid as="dl" min="xs" gap="sm" {{ $attributes->class(['uwata-stats', 'uwata-stats--boxed' => $variant === 'boxed']) }}>
    {{ $slot }}
</x-layout.grid>
