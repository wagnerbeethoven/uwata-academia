{{-- Indicador (#131): rótulo, valor, unidade e variação opcionais. Dentro de <x-ui.stats>.
     Valor com marcação vai no slot; delta-label dá o nome acessível de uma variação em símbolo (↑, ↓). --}}
@props(['label', 'value' => null, 'unit' => null, 'delta' => null, 'deltaLabel' => null, 'alert' => false])
<div {{ $attributes->class(['uwata-stat', 'uwata-stat--alert' => $alert]) }}>
    <dt class="uwata-stat__label">{{ $label }}</dt>
    <dd class="uwata-stat__value">@if($slot->isNotEmpty()){{ $slot }}@else{{ $value ?? '—' }}@endif @if(filled($unit))<small class="uwata-stat__unit">{{ $unit }}</small>@endif @if(filled($delta))<small class="uwata-stat__delta" @if(filled($deltaLabel)) aria-label="{{ $deltaLabel }}" @endif>{{ $delta }}</small>@endif</dd>
</div>
