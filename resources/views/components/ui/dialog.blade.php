{{-- Base única de diálogo do app (#133): fundo, foco preso, Esc fecha, rolagem do fundo travada e folha inferior no celular.
     show e close são expressões Alpine do x-data em volta; o foco volta ao gatilho pelo x-trap (quem chama pode reforçar).
     size: sm (confirmação), md (formulário), lg (vídeo). variant="media": fundo mais escuro.
     dismissible=false: clique fora não fecha (confirmação exige resposta). inert: esconde o resto da página de leitores de tela.
     panel-id: id do painel com role="dialog" (alvo de aria-controls do gatilho). --}}
@props([
    'show',
    'close',
    'role' => 'dialog',
    'labelledby' => null,
    'describedby' => null,
    'size' => 'md',
    'variant' => null,
    'dismissible' => true,
    'inert' => false,
    'teleport' => false,
    'panelClass' => null,
    'panelId' => null,
])

@php
    $trap = 'x-trap'.($inert ? '.inert' : '').'.noscroll';
    $aria = new \Illuminate\View\ComponentAttributeBag(array_filter(['id' => $panelId, 'aria-labelledby' => $labelledby, 'aria-describedby' => $describedby]));
    $panelClasses = implode(' ', array_filter(['uwata-dialog__panel', 'uwata-dialog__panel--'.$size, $panelClass]));
@endphp

@if($teleport)<template x-teleport="body">@endif
<div {{ $attributes->class(['uwata-dialog', 'uwata-dialog--media' => $variant === 'media']) }} x-show="{{ $show }}" x-cloak x-transition.opacity
     @keydown.escape.stop="{{ $close }}" @if($dismissible) @click.self="{{ $close }}" @endif>
    <div class="{{ $panelClasses }}" role="{{ $role }}" aria-modal="true" {{ $aria }}
         {{ $trap }}="{{ $show }}">
        {{ $slot }}
    </div>
</div>
@if($teleport)</template>@endif
