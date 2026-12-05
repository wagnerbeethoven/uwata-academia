@props(['nome' => '', 'src' => null, 'size' => 'md'])
{{-- Avatar de pessoa (aluno, professor, gestor). Hoje só iniciais: o Uwata ainda não entrega a foto para a Academia
     (a foto é privada e sai por /fotos/{user} com checagem de acesso). Quando entregar, basta passar `src`. --}}
@php
    $pixels = ['sm' => 32, 'md' => 40, 'lg' => 48, 'xl' => 56, '2xl' => 72];
    $size = array_key_exists($size, $pixels) ? $size : 'md';
    $partes = preg_split('/\s+/u', trim((string) $nome), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $iniciais = $partes === [] ? '?' : mb_strtoupper(mb_substr($partes[0], 0, 1).(count($partes) > 1 ? mb_substr($partes[array_key_last($partes)], 0, 1) : ''));
@endphp
<span {{ $attributes->class(['uwata-avatar', 'uwata-avatar--'.$size]) }} aria-hidden="true">
    @if($src)<img src="{{ $src }}" alt="" width="{{ $pixels[$size] }}" height="{{ $pixels[$size] }}" loading="lazy" decoding="async">@else{{ $iniciais }}@endif
</span>
