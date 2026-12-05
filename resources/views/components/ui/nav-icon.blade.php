@props(['name', 'size' => 22])
{{-- Aponta para o símbolo em x-ui.nav-sprite, que o layout da academia desenha uma vez. --}}
<svg viewBox="0 0 24 24" width="{{ $size }}" height="{{ $size }}" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><use href="#nav-{{ $name }}"/></svg>
