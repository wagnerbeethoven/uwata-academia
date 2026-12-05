@php use App\Support\Dinheiro; @endphp
<x-layouts.app :title="'Caixa'">
    <x-layout.page width="wide">
        <x-layout.stack>
            <header class="ac-head" data-page-heading>
                <div><h1>Caixa</h1><p class="ac-head__sub">Pagamentos registrados em {{ $ehHoje ? 'hoje' : $dia->format('d/m/Y') }}, para fechar o dia.</p></div>
                <nav class="ac-segments" aria-label="Dia">
                    <a href="{{ route('academia.caixa.index', [$academia, 'data' => $anterior]) }}">← Dia anterior</a>
                    <a href="{{ route('academia.caixa.index', $academia) }}" @if($ehHoje) aria-current="page" @endif>Hoje</a>
                    @if($proximo)<a href="{{ route('academia.caixa.index', [$academia, 'data' => $proximo]) }}">Dia seguinte →</a>@endif
                </nav>
            </header>

            <section class="ac-kpis" aria-label="Resumo do dia">
                <div class="ac-kpi">
                    <span class="ac-kpi__label">Total do dia</span>
                    <strong class="ac-kpi__value">{{ Dinheiro::formatar($total) }}</strong>
                    <span class="ac-kpi__note">{{ $pagamentos->count() }} {{ $pagamentos->count() === 1 ? 'pagamento' : 'pagamentos' }}</span>
                </div>
                @foreach($porForma as $linha)
                    <div class="ac-kpi">
                        <span class="ac-kpi__label">{{ $linha['forma'] }}</span>
                        <strong class="ac-kpi__value">{{ Dinheiro::formatar($linha['valor']) }}</strong>
                        <span class="ac-kpi__note">{{ $linha['quantidade'] }} {{ $linha['quantidade'] === 1 ? 'pagamento' : 'pagamentos' }}</span>
                    </div>
                @endforeach
                <div class="ac-kpi">
                    <span class="ac-kpi__label">Acumulado do mês</span>
                    <strong class="ac-kpi__value">{{ Dinheiro::formatar($noMes) }}</strong>
                    <span class="ac-kpi__note">Do dia 1 até {{ $dia->format('d/m') }}</span>
                </div>
            </section>

            @if($pagamentos->isNotEmpty())
            <div class="uwata-table-wrap ac-card">
                <table class="uwata-table uwata-table--stack ac-finance">
                    <thead><tr><th scope="col">Hora</th><th scope="col">Aluno</th><th scope="col">Competência</th><th scope="col">Forma</th><th scope="col">Registrado por</th><th scope="col" class="is-numeric">Valor</th></tr></thead>
                    <tbody>
                    @foreach($pagamentos as $c)
                        <tr>
                            <td data-label="Hora">{{ $c->pago_em?->format('H:i') }}</td>
                            <td data-label="Aluno"><x-ui.pessoa size="sm" :nome="$c->matricula->aluno_nome ?? 'Aluno #'.$c->matricula->uwata_user_id" /></td>
                            <td data-label="Competência">{{ $c->competencia->format('m/Y') }}</td>
                            <td data-label="Forma">{{ $c->forma_pagamento?->rotulo() }}</td>
                            <td data-label="Registrado por"><span class="ac-sub">{{ $c->registrada_por ? ($operadores[$c->registrada_por] ?? '—') : 'Automático' }}</span></td>
                            <td data-label="Valor" class="is-numeric ac-money">{{ Dinheiro::formatar($c->valor_centavos) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot><tr><td colspan="5" data-label="Total">Total do dia</td><td class="is-numeric ac-money" data-label="Total">{{ Dinheiro::formatar($total) }}</td></tr></tfoot>
                </table>
            </div>
            @else
                <x-ui.empty title="Nenhum pagamento neste dia" boxed>Os pagamentos registrados em Cobranças aparecem aqui.</x-ui.empty>
            @endif
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
