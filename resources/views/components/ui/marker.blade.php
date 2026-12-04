@props(['marker', 'size' => 'md'])

{{-- Marcador do treino (A, B, 1…) na cor do treino. Decorativo: o nome do treino vai junto em texto. --}}
<span {{ $attributes->class(['uwata-v2-marker', "uwata-v2-marker--{$size}", "uwata-treino-{$marker->color}"]) }} aria-hidden="true">{{ $marker->marker }}</span>
