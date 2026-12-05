@props(['persona', 'eager' => false])
@php
    $base = asset('img/landing/pessoas/'.$persona['slug']);
    $alt = ucfirst($persona['descricao']).' conversam de frente um para o outro, sorrindo, numa academia de paredes verdes e plantas.';
@endphp
<picture>
    <source type="image/avif" srcset="{{ $base }}-1264.avif" sizes="(min-width: 1024px) 560px, 100vw">
    <source type="image/webp" srcset="{{ $base }}-760.webp 760w, {{ $base }}-1264.webp 1264w" sizes="(min-width: 1024px) 560px, 100vw">
    <img src="{{ $base }}-1264.webp" width="1264" height="848" alt="{{ $alt }}" @if($eager) fetchpriority="high" @else loading="lazy" @endif>
</picture>
