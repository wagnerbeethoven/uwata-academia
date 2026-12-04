{{-- Retorno de ações (flash `status`, `warning`, `error`) e Flux::toast() como toast fixo na tela.
     Códigos do Fortify (ex.: verification-link-sent) ficam nas telas que os traduzem. --}}
@php
    $flash = collect(['success' => session('status'), 'warning' => session('warning'), 'error' => session('error')])
        ->filter(fn ($text) => is_string($text) && filled($text) && ! preg_match('/^[a-z0-9]+(-[a-z0-9]+)+$/', $text))
        ->map(fn ($text, $variant) => ['variant' => $variant, 'text' => $text])
        ->values();
@endphp
<div class="uwata-toasts" x-data="flashToasts({{ Js::encode($flash) }})" role="status" aria-live="polite" aria-relevant="additions">
    <template x-for="toast in items" :key="toast.id">
        <div class="uwata-toast" :class="'is-' + toast.tone" :role="toast.tone === 'error' ? 'alert' : null"
            x-transition.opacity @mouseenter="pause(toast)" @mouseleave="resume(toast)" @focusin="pause(toast)" @focusout="resume(toast)">
            <span class="uwata-toast__icon" x-show="toast.tone === 'success'"><x-ui.action-icon action="notice-success" size="20" /></span>
            <span class="uwata-toast__icon" x-show="toast.tone === 'info'"><x-ui.action-icon action="notice-info" size="20" /></span>
            <span class="uwata-toast__icon" x-show="toast.tone === 'warning'"><x-ui.action-icon action="notice-warning" size="20" /></span>
            <span class="uwata-toast__icon" x-show="toast.tone === 'error'"><x-ui.action-icon action="notice-error" size="20" /></span>
            <div class="uwata-toast__content">
                <strong class="uwata-toast__title" x-show="toast.title" x-text="toast.title"></strong>
                <span x-text="toast.text"></span>
            </div>
            <button type="button" class="uwata-toast__close" @click="close(toast.id)" aria-label="Fechar aviso">
                <x-ui.action-icon action="close" size="18" />
            </button>
        </div>
    </template>
</div>
