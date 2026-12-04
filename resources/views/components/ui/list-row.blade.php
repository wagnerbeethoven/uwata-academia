@props(['title', 'href' => null, 'detail' => null, 'icon' => null, 'tone' => 'neutral'])

{{--
    Linha de lista: à esquerda ícone em quadradinho (`icon` + `tone`) ou o slot `leading` (avatar, marcador);
    à direita o slot `trailing` ou, com `href`, a seta. `tone` só muda a cor: ícone e texto carregam o sentido.
    Use dentro de `<ul class="uwata-v2-list">`, que desenha a divisória recuada.
--}}
@php
    if (! in_array($tone, ['info', 'warn', 'danger', 'ok', 'neutral'], true)) {
        throw new \InvalidArgumentException('Tom de linha inválido.');
    }
    $tag = $href !== null ? 'a' : 'div';
@endphp
<{{ $tag }} @if ($href !== null) href="{{ $href }}" @endif {{ $attributes->class(['uwata-v2-row', 'uwata-v2-row--link' => $href !== null]) }}>
    @isset($leading)
        <span class="uwata-v2-row-leading">{{ $leading }}</span>
    @elseif ($icon !== null)
        <span class="uwata-v2-row-icon uwata-v2-row-icon--{{ $tone }}" aria-hidden="true"><x-ui.icon :name="$icon" :size="20" /></span>
    @endisset
    <span class="uwata-v2-row-text">
        <span class="uwata-v2-row-title">{{ $title }}</span>
        @if ($detail !== null)<span class="uwata-v2-row-detail">{{ $detail }}</span>@endif
    </span>
    @isset($trailing)
        <span class="uwata-v2-row-trailing">{{ $trailing }}</span>
    @elseif ($href !== null)
        <span class="uwata-v2-row-chevron" aria-hidden="true"><x-ui.icon name="chevron-right" :size="20" /></span>
    @endisset
</{{ $tag }}>
