@props(['linhas', 'rotulo' => 'Gráfico de barras'])
{{-- Barras agrupadas por mês, desenhadas no servidor (SVG, sem JavaScript): "esperado" em tom claro e "recebido" em tom cheio.
     Cada linha: rotulo, esperado e recebido (centavos), atual. A tabela escondida repete os números para leitor de tela. --}}
@php
    $largura = 640; $altura = 240; $margemEsq = 56; $margemTopo = 24; $margemBase = 28;
    $maximo = max(1, ...array_map(fn ($l) => max($l['esperado'], $l['recebido']), $linhas));
    $passo = 10 ** max(0, strlen((string) intdiv($maximo, 100)) - 1) * 100;
    $topo = (int) (ceil($maximo / $passo) * $passo);
    $area = $altura - $margemTopo - $margemBase;
    $grupo = ($largura - $margemEsq) / max(1, count($linhas));
    $barra = min(34, $grupo * 0.3);
    $y = fn (int $v) => $margemTopo + $area - ($v / $topo) * $area;
@endphp
<figure class="ac-chart">
    <svg viewBox="0 0 {{ $largura }} {{ $altura }}" role="img" aria-label="{{ $rotulo }}" preserveAspectRatio="xMidYMid meet">
        @foreach([0, 1, 2, 3, 4] as $g)
            @php $gy = $margemTopo + $area - ($g / 4) * $area; @endphp
            <line class="ac-chart__grid" x1="{{ $margemEsq }}" x2="{{ $largura }}" y1="{{ $gy }}" y2="{{ $gy }}" />
            <text class="ac-chart__label" x="{{ $margemEsq - 8 }}" y="{{ $gy + 4 }}" text-anchor="end">{{ \App\Support\Dinheiro::compacto((int) ($topo * $g / 4)) }}</text>
        @endforeach
        @foreach($linhas as $i => $l)
            @php $cx = $margemEsq + $grupo * $i + $grupo / 2; @endphp
            <rect class="ac-chart__bar ac-chart__bar--esperado" x="{{ $cx - $barra - 2 }}" y="{{ $y($l['esperado']) }}" width="{{ $barra }}" height="{{ max(0, $margemTopo + $area - $y($l['esperado'])) }}" rx="4" />
            <rect class="ac-chart__bar ac-chart__bar--recebido" x="{{ $cx + 2 }}" y="{{ $y($l['recebido']) }}" width="{{ $barra }}" height="{{ max(0, $margemTopo + $area - $y($l['recebido'])) }}" rx="4" />
            @if($l['recebido'] > 0)<text class="ac-chart__value" x="{{ $cx + 2 + $barra / 2 }}" y="{{ $y($l['recebido']) - 6 }}" text-anchor="middle">{{ \App\Support\Dinheiro::compacto($l['recebido']) }}</text>@endif
            <text class="ac-chart__label @if($l['atual']) is-current @endif" x="{{ $cx }}" y="{{ $altura - 8 }}" text-anchor="middle">{{ $l['rotulo'] }}</text>
        @endforeach
    </svg>
    <figcaption class="ac-chart__legend"><span><i class="ac-chart__key ac-chart__key--esperado"></i>A receber no mês</span><span><i class="ac-chart__key ac-chart__key--recebido"></i>Recebido</span></figcaption>
    <table class="sr-only"><caption>{{ $rotulo }}</caption><thead><tr><th scope="col">Mês</th><th scope="col">Esperado</th><th scope="col">Recebido</th></tr></thead><tbody>
        @foreach($linhas as $l)<tr><th scope="row">{{ $l['rotulo'] }}</th><td>{{ \App\Support\Dinheiro::formatar($l['esperado']) }}</td><td>{{ \App\Support\Dinheiro::formatar($l['recebido']) }}</td></tr>@endforeach
    </tbody></table>
</figure>
