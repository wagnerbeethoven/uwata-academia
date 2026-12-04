@props(['variant' => 'info', 'title' => null, 'live' => false])
@php
    if (! in_array($variant, ['info', 'success', 'warning', 'error'], true)) {
        throw new \InvalidArgumentException('Variante de aviso inválida.');
    }
    $liveRole = $live ? ($variant === 'error' ? 'alert' : 'status') : null;
@endphp
<div @if($liveRole) role="{{ $liveRole }}" aria-atomic="true" @endif {{ $attributes->class(['uwata-notice', 'uwata-notice--'.$variant]) }}>
    <span class="uwata-notice__icon"><x-ui.action-icon :action="'notice-'.$variant" size="20" /></span>
    <div class="uwata-notice__content">
        @if($title)<strong class="uwata-notice__title">{{ $title }}</strong>@endif
        {{ $slot }}
    </div>
</div>
