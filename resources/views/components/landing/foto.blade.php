@props(['persona', 'eager' => false])
@php
    $base = asset('img/landing/pessoas/'.$persona['slug']);
    $alt = 'Imagem ilustrativa gerada por IA: '.$persona['descricao'].' olham o treino no tablet.';
@endphp
<picture>
    <source type="image/avif" srcset="{{ $base }}-1264.avif" sizes="(min-width: 1024px) 560px, 100vw">
    <source type="image/webp" srcset="{{ $base }}-760.webp 760w, {{ $base }}-1264.webp 1264w" sizes="(min-width: 1024px) 560px, 100vw">
    <img src="{{ $base }}-1264.webp" width="1264" height="848" alt="{{ $alt }}" @if($eager) fetchpriority="high" @else loading="lazy" @endif>
</picture>
