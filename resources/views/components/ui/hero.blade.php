@props(['color' => null])

{{-- Destaque da tela: superfície na cor do treino (ou verde da marca). Ações só pelo slot, com <x-ui.button>. --}}
<section {{ $attributes->class(['uwata-v2-hero', "uwata-treino-{$color}" => $color !== null, 'uwata-v2-hero--brand' => $color === null]) }}>
    @isset($kicker)<p class="uwata-v2-hero-kicker">{{ $kicker }}</p>@endisset
    @isset($title)<h2 class="uwata-v2-hero-title">{{ $title }}</h2>@endisset
    @isset($body)<div class="uwata-v2-hero-body">{{ $body }}</div>@endisset
    {{ $slot }}
    @isset($actions)<div class="uwata-v2-hero-actions">{{ $actions }}</div>@endisset
</section>
