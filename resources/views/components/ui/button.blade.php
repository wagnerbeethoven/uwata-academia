@props([
    'variant' => 'primary',
    'size' => 'md',
    'action' => null,
    'icon' => null,
    'iconOnly' => false,
    'iconPosition' => 'start',
    'label' => null,
    'href' => null,
    'type' => 'button',
    'disabled' => false,
    'loading' => false,
])
@php
    if (! in_array($variant, ['primary', 'secondary', 'text', 'danger', 'link', 'site'], true) || ! in_array($size, ['sm', 'md', 'lg'], true)) {
        throw new \InvalidArgumentException('Variante ou tamanho de botão inválido.');
    }
    $icon = $icon ?? $variant !== 'link';
    if (! in_array($iconPosition, ['start', 'end'], true)) {
        throw new \InvalidArgumentException('Posição de ícone inválida.');
    }
    if ($iconOnly && (! filled($label) || ! $action || ! $icon)) {
        throw new \InvalidArgumentException('Botão só com ícone exige ação e rótulo.');
    }
    $iconSize = ['sm' => 16, 'md' => 18, 'lg' => 20][$size];
    $blocked = $disabled || $loading;
    $isLink = $href !== null || $attributes->has('x-bind:href');
    $controlAttributes = $blocked ? $attributes->except('x-bind:href') : $attributes;
    $actionLabel = $action ? \App\Support\ActionIcon::for($action)['label'] : '';
    $classes = ['uwata-button', 'uwata-button--'.$variant, 'uwata-button--'.$size, 'uwata-button--icon' => $iconOnly];
    // Tooltip do Flux nomeia o botão pelo próprio texto (aria-labelledby): com rótulo do Alpine
    // ficaria o texto fixo ("Excluir" em vez de "Remover Treino B"). Nesse caso vale o x-bind:title.
    $tooltip = $iconOnly && ! $attributes->has('x-bind:aria-label');
@endphp
@if($tooltip)<flux:tooltip :content="$label">@endif
@if($isLink)
<a @if(! $blocked && $href !== null) href="{{ $href }}" @elseif($blocked) role="link" aria-disabled="true" tabindex="-1" inert @endif @if($loading) aria-busy="true" @endif @if($label) aria-label="{{ $label }}" @endif @if($iconOnly) data-tooltip="{{ $label }}" @endif @if($iconOnly && ! $tooltip) data-own-tooltip @endif {{ $controlAttributes->class($classes) }}>
@else
<button type="{{ $type }}" @disabled($blocked) @if($loading) aria-busy="true" @endif @if($label) aria-label="{{ $label }}" @endif @if($iconOnly) data-tooltip="{{ $label }}" @endif @if($iconOnly && ! $tooltip) data-own-tooltip @endif {{ $attributes->class($classes) }}>
@endif
    @if($loading)
        <span class="uwata-button__spinner"><x-ui.action-icon action="loading" :size="$iconSize" /></span>
    @elseif($icon && $action && $iconPosition === 'start')
        <x-ui.action-icon :action="$action" :size="$iconSize" />
    @endif
    @if(! $iconOnly)<span data-action-label>{{ $slot->isEmpty() ? ($label ?? $actionLabel) : $slot }}</span>@endif
    @if(! $loading && $icon && $action && $iconPosition === 'end')
        <x-ui.action-icon :action="$action" :size="$iconSize" />
    @endif
@if($isLink)</a>@else</button>@endif
@if($tooltip)</flux:tooltip>@endif
