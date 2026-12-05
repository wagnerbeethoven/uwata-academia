@props(['href', 'icon', 'current' => false])
{{-- Item da barra lateral do desktop, igual ao do Uwata: dica com a barra recolhida e data-current na página atual. --}}
<ui-tooltip position="right center" data-flux-tooltip>
    <a href="{{ $href }}" class="uwata-sidebar-item" data-flux-sidebar-item @if($current) data-current aria-current="page" @endif><x-ui.nav-icon :name="$icon" :size="16" /><span data-content>{{ $slot }}</span></a>
    <div popover="manual" class="uwata-sidebar-tip" data-flux-tooltip-content>{{ $slot }}</div>
</ui-tooltip>
