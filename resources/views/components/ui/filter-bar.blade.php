@props([
    'label' => 'Filtrar resultados',
    'action' => null,
    'clearUrl' => null,
    'clearLabel' => 'Limpar',
    'count' => null,
    'countSingular' => 'resultado',
    'countPlural' => 'resultados',
    'variant' => 'default',
    'live' => false,
    'collapsible' => null,
    'active' => null,
])
@php
    $collapsible = $collapsible ?? $variant !== 'embedded';
    $active = $active ?? filled($clearUrl);
@endphp

@if($collapsible)
{{-- Mesmo markup de <x-ui.disclosure>: abertura e fechamento condicionais impedem usar o componente. --}}
<details class="uwata-disclosure uwata-filter-disclosure" data-filter-panel @if($active) open @endif>
    <summary><span class="uwata-disclosure__text"><span class="uwata-disclosure__title">Filtrar</span>@if($active)<span class="uwata-disclosure__meta">Filtros ativos</span>@endif</span></summary>
    <div class="uwata-disclosure__content uwata-filter-disclosure__content">
@endif
@if($live)
<div role="group" aria-label="{{ $label }}" {{ $attributes->class(['uwata-filter-bar', 'uwata-filter-bar--chips' => $variant === 'chips', 'uwata-filter-bar--embedded' => $variant === 'embedded' || $collapsible]) }}>
@else
<form method="GET" @if($action) action="{{ $action }}" @endif aria-label="{{ $label }}" {{ $attributes->class(['uwata-filter-bar', 'uwata-filter-bar--chips' => $variant === 'chips', 'uwata-filter-bar--embedded' => $variant === 'embedded' || $collapsible]) }}>
@endif
    {{ $slot }}
    @if(isset($actions) || ! $live)
    <div class="uwata-filter-bar__actions">
        @isset($actions)
            {{ $actions }}
        @else
        <x-ui.button type="submit" action="filter" size="sm">Filtrar</x-ui.button>
        @if($clearUrl)<x-ui.button :href="$clearUrl" variant="text" action="clear-filters" size="sm">{{ $clearLabel }}</x-ui.button>@endif
        @endisset
    </div>
    @endif
    @isset($footer)
        <div class="uwata-filter-bar__footer">{{ $footer }}</div>
    @endisset
@if($live)</div>@else</form>@endif
@if($collapsible)</div></details>@endif
@isset($chips)
    <div class="uwata-filter-bar__chips">{{ $chips }}</div>
@endisset
@if($count !== null)
    <p class="uwata-filter-bar__count" role="status">{{ \App\Support\Plural::of($count, $countSingular, $countPlural) }}</p>
@endif
