@php use App\Support\Dinheiro; @endphp
<x-layouts.app :title="'Painel'">
    <x-layout.page width="wide">
        <x-layout.stack>
            <header class="ac-head"><div><h1>Painel</h1><p class="ac-head__sub">{{ $academia->nome }} · visão de hoje</p></div>
                <x-layout.actions align="start">
                    <x-ui.button variant="secondary" :icon="false" :href="route('academia.presencas.index', $academia)">Registrar entrada</x-ui.button>
                    <x-ui.button :href="route('academia.matriculas.create', $academia)" action="create">Nova matrícula</x-ui.button>
                </x-layout.actions>
            </header>
            @if($primeirosPassos !== [])
                <section class="ac-card ac-pad" aria-labelledby="primeiros-passos">
                    <h2 id="primeiros-passos">Primeiros passos</h2>
                    <p>Três passos e a academia está no ar. O painel se enche conforme você matricula e cobra.</p>
                    <ol class="ac-passos">
                        @foreach($primeirosPassos as $passo)
                            <li class="{{ $passo['feito'] ? 'is-feito' : '' }}">
                                @if($passo['feito'])<span class="ac-passos__marca" aria-hidden="true">✓</span><span class="sr-only">Feito: </span>{{ $passo['rotulo'] }}@else<a class="ac-link" href="{{ $passo['url'] }}">{{ $passo['rotulo'] }}</a>@endif
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif
            @if($emRisco > 0)
                <x-ui.notice variant="warning">{{ $emRisco }} {{ $emRisco === 1 ? 'aluno ativo está' : 'alunos ativos estão' }} sem vir há duas semanas ou mais. <a href="{{ route('academia.retencao.index', $academia) }}">Ver quem são</a></x-ui.notice>
            @endif
            @if($cobrancasEmAtraso > 0)
                <x-ui.notice variant="warning">{{ $cobrancasEmAtraso }} {{ $cobrancasEmAtraso === 1 ? 'cobrança em atraso' : 'cobranças em atraso' }}, somando {{ Dinheiro::formatar($valorEmAtraso) }}. <a href="{{ route('academia.cobrancas.index', [$academia, 'situacao' => 'atraso']) }}">Ver cobranças</a></x-ui.notice>
            @endif
            @php $uso = $limiteAlunos > 0 ? min(100, (int) round($alunosAtivos / $limiteAlunos * 100)) : 0; @endphp
            @if($alunosAtivos >= $limiteAlunos)
                <x-ui.notice variant="warning">A academia chegou ao limite de {{ $limiteAlunos }} alunos ativos (100 por professor ativo). Para matricular mais, cadastre outro professor. <a href="{{ route('academia.professores.index', $academia) }}">Ver professores</a></x-ui.notice>
            @elseif($uso >= 90)
                <x-ui.notice variant="info">{{ $alunosAtivos }} de {{ $limiteAlunos }} alunos: faltam {{ $limiteAlunos - $alunosAtivos }} vagas. Cada professor ativo abre mais 100.</x-ui.notice>
            @endif
            <section class="ac-kpis" aria-label="Resumo financeiro">
                <div class="ac-kpi">
                    <span class="ac-kpi__label">Recebido no mês</span>
                    <strong class="ac-kpi__value">{{ Dinheiro::formatar($recebidoNoMes) }}</strong>
                    @if($resumo['variacao'] !== null)
                        <span class="ac-kpi__note {{ $resumo['variacao'] >= 0 ? 'is-up' : 'is-down' }}">{{ $resumo['variacao'] >= 0 ? '▲' : '▼' }} {{ abs($resumo['variacao']) }}% sobre o mês anterior</span>
                    @else
                        <span class="ac-kpi__note">Sem mês anterior para comparar</span>
                    @endif
                </div>
                <div class="ac-kpi">
                    <span class="ac-kpi__label">A receber</span>
                    <strong class="ac-kpi__value">{{ Dinheiro::formatar($resumo['a_receber']) }}</strong>
                    <span class="ac-kpi__note">{{ Dinheiro::formatar($resumo['previsto_30']) }} vencem em 30 dias</span>
                </div>
                <div class="ac-kpi @if($cobrancasEmAtraso > 0) ac-kpi--alert @endif">
                    <span class="ac-kpi__label">Em atraso</span>
                    <strong class="ac-kpi__value">{{ Dinheiro::formatar($valorEmAtraso) }}</strong>
                    <span class="ac-kpi__note">{{ $resumo['inadimplencia'] !== null ? number_format($resumo['inadimplencia'], 1, ',', '.').'% do emitido em 90 dias' : 'Sem histórico de 90 dias' }}</span>
                </div>
                <div class="ac-kpi">
                    <span class="ac-kpi__label">Receita mensal recorrente</span>
                    <strong class="ac-kpi__value">{{ Dinheiro::formatar($receitaRecorrente) }}</strong>
                    <span class="ac-kpi__note">{{ $ativas }} {{ $ativas === 1 ? 'matrícula ativa' : 'matrículas ativas' }}</span>
                </div>
                <div class="ac-kpi @if($uso >= 100) ac-kpi--alert @endif">
                    <span class="ac-kpi__label">Alunos ativos</span>
                    <strong class="ac-kpi__value">{{ $alunosAtivos }} de {{ $limiteAlunos }}</strong>
                    <div class="ac-aging__track" role="progressbar" aria-label="Uso do limite de alunos" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $uso }}"><span class="ac-aging__fill" style="width: {{ $uso }}%"></span></div>
                    <span class="ac-kpi__note">100 por professor ativo</span>
                </div>
            </section>

            <div class="ac-split">
                <section class="ac-card ac-pad">
                    <h2>Fluxo de caixa, últimos 6 meses</h2>
                    <x-ui.barras :linhas="$fluxo" rotulo="Recebido e a receber por mês, últimos 6 meses" />
                </section>
                <section class="ac-card ac-pad">
                    <h2>Atraso por idade</h2>
                    @php $maiorAtraso = max(1, ...array_column($idadeDoAtraso, 'valor')); @endphp
                    <ul class="ac-aging">
                        @foreach($idadeDoAtraso as $faixa)
                            <li>
                                <div class="ac-aging__row"><span>{{ $faixa['faixa'] }} <span class="ac-sub">· {{ $faixa['quantidade'] }}</span></span><strong>{{ Dinheiro::formatar($faixa['valor']) }}</strong></div>
                                <div class="ac-aging__track"><span class="ac-aging__fill" style="width: {{ round($faixa['valor'] / $maiorAtraso * 100) }}%"></span></div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            </div>

            <x-ui.stats variant="boxed">
                <x-ui.stat label="Matrículas ativas" :value="$ativas" />
                <x-ui.stat label="Vencem em 30 dias" :value="$vencendo" />
                <x-ui.stat label="Entradas hoje" :value="$entradasHoje" />
                <x-ui.stat label="Alunos em risco" :value="$emRisco" :alert="$emRisco > 0" />
            </x-ui.stats>


            <div class="ac-two">
            <section class="ac-card ac-pad"><h2>Próximos vencimentos</h2>
            @forelse($proximosVencimentos as $matricula)
                <x-ui.list-item>
                    <div><strong>{{ $matricula->aluno_nome ?? 'Aluno #'.$matricula->uwata_user_id }}</strong><div>Vence {{ $matricula->fim->format('d/m/Y') }}</div></div>
                    <x-slot:actions><x-ui.button variant="text" size="sm" :icon="false" :href="route('academia.matriculas.show', [$academia, $matricula])">Detalhes</x-ui.button></x-slot:actions>
                </x-ui.list-item>
            @empty
                <x-ui.empty title="Nenhum vencimento à vista" boxed>As matrículas ativas com data final aparecem aqui.</x-ui.empty>
            @endforelse

            </section>
            <section class="ac-card ac-pad"><h2>Maiores atrasos</h2>
            @forelse($maisAtrasadas as $cobranca)
                <x-ui.list-item>
                    <div><strong>{{ $cobranca->matricula?->aluno_nome ?? 'Aluno #'.$cobranca->matricula?->uwata_user_id }}</strong><div>{{ Dinheiro::formatar($cobranca->valor_centavos) }} · venceu {{ $cobranca->vencimento->format('d/m/Y') }}</div></div>
                    <x-slot:actions><x-ui.badge tone="danger">Em atraso</x-ui.badge></x-slot:actions>
                </x-ui.list-item>
            @empty
                <x-ui.empty title="Ninguém em atraso" boxed>Nenhuma cobrança pendente com vencimento passado.</x-ui.empty>
            @endforelse
            </section>
            </div>
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
