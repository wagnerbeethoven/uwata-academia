{{-- Item de x-ui.tabs. Navegação: href + active. Painel: model (variável Alpine) + value + controls
     (id do painel); com href também, o link continua funcionando sem JavaScript. --}}
@props([
    'href' => null,
    'active' => false,
    'count' => null,
    'model' => null,
    'value' => null,
    'controls' => null,
])
@php
    if ($model !== null && ($value === null || $controls === null)) {
        throw new \InvalidArgumentException('Aba de painel exige value e controls.');
    }
    $selected = $model !== null ? $model.' === '.\Illuminate\Support\Js::from((string) $value) : null;
@endphp
@if($model !== null)
<{{ $href !== null ? 'a' : 'button' }} @if($href !== null) href="{{ $href }}" @else type="button" @endif role="tab" aria-controls="{{ $controls }}"
    @click.prevent="{{ $model }} = {{ \Illuminate\Support\Js::from((string) $value) }}"
    :class="{ 'is-active': {{ $selected }} }" :aria-selected="({{ $selected }}).toString()" :tabindex="{{ $selected }} ? 0 : -1"
    {{ $attributes->class(['uwata-tabs__item']) }}>{{ $slot }}@if($count !== null) <span class="uwata-tabs__count">{{ $count }}</span>@endif</{{ $href !== null ? 'a' : 'button' }}>
@else
<a href="{{ $href }}"@if($active) aria-current="page"@endif {{ $attributes->class(['uwata-tabs__item', 'is-active' => $active]) }}>{{ $slot }}@if($count !== null) <span class="uwata-tabs__count">{{ $count }}</span>@endif</a>
@endif
