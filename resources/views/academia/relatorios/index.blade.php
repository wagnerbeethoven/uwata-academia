@php use App\Support\Dinheiro; @endphp
<x-layouts.app :title="'Relatórios'">
    <x-layout.page width="wide">
        <x-layout.stack>
            <header class="ac-head" data-page-heading><div><h1>Relatórios</h1><p class="ac-head__sub">Caixa, previsão e retrato da base de alunos.</p></div></header>

            <section class="ac-kpis" aria-label="Resumo financeiro">
                <div class="ac-kpi">
                    <span class="ac-kpi__label">Recebido no mês</span>
                    <strong class="ac-kpi__value">{{ Dinheiro::formatar($resumo['recebido_mes']) }}</strong>
                    @if($resumo['variacao'] !== null)
                        <span class="ac-kpi__note {{ $resumo['variacao'] >= 0 ? 'is-up' : 'is-down' }}">{{ $resumo['variacao'] >= 0 ? '▲' : '▼' }} {{ abs($resumo['variacao']) }}% sobre o mês anterior</span>
                    @else
                        <span class="ac-kpi__note">Sem mês anterior para comparar</span>
                    @endif
                </div>
                <div class="ac-kpi">
                    <span class="ac-kpi__label">A receber</span>
                    <strong class="ac-kpi__value">{{ Dinheiro::formatar($pendente) }}</strong>
                    <span class="ac-kpi__note">Todas as cobranças pendentes</span>
                </div>
                <div class="ac-kpi @if($emAtraso > 0) ac-kpi--alert @endif">
                    <span class="ac-kpi__label">Em atraso</span>
                    <strong class="ac-kpi__value">{{ Dinheiro::formatar($emAtraso) }}</strong>
                    <span class="ac-kpi__note">{{ $resumo['inadimplencia'] !== null ? number_format($resumo['inadimplencia'], 1, ',', '.').'% do emitido em 90 dias' : 'Sem histórico de 90 dias' }}</span>
                </div>
            </section>

            <section class="ac-kpis" aria-label="Indicadores da base de alunos">
                <div class="ac-kpi">
                    <span class="ac-kpi__label">Receita recorrente mensal</span>
                    <strong class="ac-kpi__value">{{ Dinheiro::formatar($base['mrr']) }}</strong>
                    <span class="ac-kpi__note">{{ $base['ativas'] }} matrículas ativas · {{ Dinheiro::formatar($base['receita_anual']) }} por ano no ritmo atual</span>
                </div>
                <div class="ac-kpi">
                    <span class="ac-kpi__label">Ticket médio</span>
                    <strong class="ac-kpi__value">{{ Dinheiro::formatar($base['ticket_medio']) }}</strong>
                    <span class="ac-kpi__note">Por aluno ativo, ao mês</span>
                </div>
                <div class="ac-kpi @if(($base['cancelamento_pct'] ?? 0) >= 5) ac-kpi--alert @endif">
                    <span class="ac-kpi__label">Entraram e saíram no mês</span>
                    <strong class="ac-kpi__value">+{{ $base['novas_mes'] }} / −{{ $base['cancelamentos_mes'] }}</strong>
                    <span class="ac-kpi__note">{{ $base['cancelamento_pct'] !== null ? number_format($base['cancelamento_pct'], 1, ',', '.').'% de cancelamento sobre a base do começo do mês' : 'Sem base no começo do mês para calcular o cancelamento' }}</span>
                </div>
            </section>

            <div class="ac-split">
                <section class="ac-card ac-pad">
                    <h2>Recebido por mês</h2>
                    <x-ui.barras :linhas="$fluxo" rotulo="Recebido e a receber por mês, últimos 6 meses" />
                </section>
                <section class="ac-card ac-pad">
                    <h2>Recebido no mês, por forma</h2>
                    @if(count($porForma) === 0)
                        <p class="ac-sub">Nenhum pagamento registrado neste mês.</p>
                    @else
                        @php $totalForma = max(1, array_sum(array_column($porForma, 'valor'))); @endphp
                        <ul class="ac-aging">
                            @foreach($porForma as $linha)
                                <li>
                                    <div class="ac-aging__row"><span>{{ $linha['forma'] }} <span class="ac-sub">· {{ round($linha['valor'] / $totalForma * 100) }}%</span></span><strong>{{ Dinheiro::formatar($linha['valor']) }}</strong></div>
                                    <div class="ac-aging__track"><span class="ac-aging__fill ac-aging__fill--ok" style="width: {{ round($linha['valor'] / $totalForma * 100) }}%"></span></div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>

            <section class="ac-card ac-pad">
                <h2>Previsão de caixa</h2>
                <p class="ac-sub">Cobranças já geradas que vencem até a data, mais uma estimativa das renovações (preço das matrículas que acabam no período vezes a taxa de permanência observada). É estimativa, não promessa.</p>
                <div class="uwata-table-wrap">
                    <table class="uwata-table uwata-table--stack">
                        <thead><tr><th scope="col">Período</th><th scope="col" class="is-numeric">Em cobranças</th><th scope="col">Renovações</th></tr></thead>
                        <tbody>
                        @foreach($previsao as $linha)
                            <tr>
                                <td data-label="Período">Próximos {{ $linha['dias'] }} dias</td>
                                <td data-label="Em cobranças" class="is-numeric ac-money">{{ Dinheiro::formatar($linha['pendentes']) }} em cobranças</td>
                                <td data-label="Renovações">{{ $linha['renovacoes'] !== null ? 'cerca de '.Dinheiro::formatar($linha['renovacoes']).' em renovações' : 'renovações sem histórico para estimar' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="ac-card ac-pad">
                <h2>Mês a mês</h2>
                <div class="uwata-table-wrap">
                    <table class="uwata-table uwata-table--stack">
                        <thead><tr><th scope="col">Mês</th><th scope="col" class="is-numeric">Recebido</th></tr></thead>
                        <tbody>
                        @foreach($receita as $mes => $valor)
                            <tr><td data-label="Mês">{{ $mes }}</td><td data-label="Recebido" class="is-numeric ac-money">{{ Dinheiro::formatar($valor) }}</td></tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <div class="ac-two">
                <section class="ac-card ac-pad">
                    <h2>Matrículas por situação</h2>
                    @if($porStatus->isEmpty())
                        <x-ui.empty title="Sem matrículas" boxed>Os números aparecem depois da primeira matrícula.</x-ui.empty>
                    @else
                        <x-ui.detail-list>
                            @foreach($porStatus as $status => $total)
                                <x-ui.detail :label="$statusRotulos[$status] ?? $status">{{ $total }}</x-ui.detail>
                            @endforeach
                        </x-ui.detail-list>
                    @endif
                </section>
                <section class="ac-card ac-pad">
                    <h2>Alunos ativos por plano</h2>
                    @if($porPlano->isEmpty())
                        <x-ui.empty title="Sem matrículas ativas" boxed>Nenhum plano com aluno ativo.</x-ui.empty>
                    @else
                        <x-ui.detail-list>
                            @foreach($porPlano as $planoId => $total)
                                <x-ui.detail :label="$planos[$planoId] ?? 'Plano removido'">{{ $total }}</x-ui.detail>
                            @endforeach
                        </x-ui.detail-list>
                    @endif
                </section>
            </div>

            <section class="ac-card ac-pad">
                <h2>Entradas por filial, últimos 30 dias</h2>
                @if($porFilial->isEmpty())
                    <x-ui.empty title="Sem entradas" boxed>Nenhuma entrada registrada nos últimos 30 dias.</x-ui.empty>
                @else
                    <x-ui.detail-list>
                        @foreach($porFilial as $filialId => $total)
                            <x-ui.detail :label="$filiais[$filialId] ?? 'Filial removida'">{{ $total }}</x-ui.detail>
                        @endforeach
                    </x-ui.detail-list>
                @endif
            </section>
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
