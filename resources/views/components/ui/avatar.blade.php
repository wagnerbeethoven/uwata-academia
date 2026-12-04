@props(['user' => null, 'seed' => null, 'avatarStyle' => 'thumbs', 'src' => null, 'size' => 'md', 'photo' => true])
{{-- Avatar do app (#134). Com user: foto (regras de User::photoUrl() e UserPhotoController) ou iniciais.
     Com seed: avatar de pseudônimo do ranking e dos desafios, com foto só quando o aluno autorizou (src). --}}
@php
    $pixels = ['sm' => 32, 'md' => 40, 'lg' => 48, 'xl' => 56, '2xl' => 72];
    $size = array_key_exists($size, $pixels) ? $size : 'md';
    $play = $user === null && $seed !== null;
    $url = $play ? ($src ?: \App\Support\PlayAvatar::dataUri((string) $seed, $avatarStyle)) : ($photo ? $user?->photoUrl() : null);
@endphp
<span {{ $attributes->class(['uwata-avatar', 'uwata-avatar--'.$size, 'uwata-avatar--play' => $play]) }} aria-hidden="true">
    @if($url)<img src="{{ $url }}" alt="" width="{{ $pixels[$size] }}" height="{{ $pixels[$size] }}" loading="lazy" decoding="async">@else{{ $user?->initials() }}@endif
</span>
