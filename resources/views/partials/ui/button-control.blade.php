{{-- Corpo do botão (a ou button). Fica fora de button.blade.php: a tag do tooltip não pode abrir e fechar em @if separados. --}}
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
