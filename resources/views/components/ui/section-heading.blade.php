{{-- Cabeçalho de seção (#128): título (prop ou slot title), descrição no slot, ícone opcional e conteúdo lateral (slot aside: selo ou botão).
     level: 2 ou 3. id vai para o título, para aria-labelledby da seção. icon: texto curto (número da etapa, glifo); svg vai no slot icon. --}}
@props(['title' => null,'level' => 2,'id' => null,'icon' => null])
@php
    if (! in_array((int) $level, [2, 3], true)) {
        throw new \InvalidArgumentException('x-ui.section-heading: level deve ser 2 ou 3.');
    }
    $tag = 'h'.(int) $level;
@endphp
<div {{ $attributes->class(['uwata-section-heading']) }}>
    @if($icon)
        <span class="uwata-section-icon" aria-hidden="true">{{ $icon }}</span>
    @endif
    <div class="uwata-section-heading__text">
        <{{ $tag }} @if($id) id="{{ $id }}" @endif>{{ $title }}</{{ $tag }}>
        @if($slot->hasActualContent())<p>{{ $slot }}</p>@endif
    </div>
    @if(isset($aside) && $aside->hasActualContent())<div class="uwata-section-heading__aside">{{ $aside }}</div>@endif
</div>
