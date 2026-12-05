{{--
    Logo do Uwata: os dois traços + o nome do produto em minúsculo (config('app.name'), D5).
    Proporções em `resources/css/components/logo.css`; o tamanho vem de `size` e a cor, do contexto.
--}}
@props([
    'href',
    'size' => 'md',
    'label' => null,
])

<a href="{{ $href }}" aria-label="{{ $label ?? config('app.name').', início' }}" {{ $attributes->class(['uwata-logo', 'uwata-logo-'.$size]) }}>
    <x-app-logo-icon class="uwata-logo-mark" />
    <span class="uwata-logo-word">{{ mb_strtolower(config('app.name')) }}</span>
</a>
