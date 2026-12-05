@props(['nome', 'sub' => null, 'href' => null, 'src' => null, 'size' => 'md'])
{{-- Pessoa em lista ou ficha: avatar, nome e uma linha de contexto. --}}
<span {{ $attributes->class(['ac-pessoa']) }}>
    <x-ui.avatar :nome="$nome" :src="$src" :size="$size" />
    <span class="ac-pessoa__texto">
        @if($href)<a class="ac-link ac-pessoa__nome" href="{{ $href }}">{{ $nome }}</a>@else<strong>{{ $nome }}</strong>@endif
        @if($sub)<span class="ac-pessoa__sub">{{ $sub }}</span>@endif
    </span>
</span>
