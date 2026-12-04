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
@if($tooltip)
<flux:tooltip :content="$label">
    @include('partials.ui.button-control')
</flux:tooltip>
@else
@include('partials.ui.button-control')
@endif

