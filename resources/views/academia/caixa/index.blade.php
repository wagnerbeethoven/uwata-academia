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

            <section class="ac-card ac-pad ac-cal" aria-label="Calendário do caixa">
                <div class="ac-cal__head">
                    <a class="ac-link" href="{{ route('academia.caixa.index', [$academia, 'data' => $calendario['mesAnterior']]) }}" aria-label="Mês anterior">←<span class="sr-only"> Mês anterior</span></a>
                    <h2>{{ $calendario['titulo'] }}</h2>
                    @if($calendario['mesSeguinte'])<a class="ac-link" href="{{ route('academia.caixa.index', [$academia, 'data' => $calendario['mesSeguinte']]) }}" aria-label="Mês seguinte">→<span class="sr-only"> Mês seguinte</span></a>@else<span aria-hidden="true"></span>@endif
                </div>
                <table class="ac-cal__grid">
                    <thead><tr>@foreach(['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'] as $nome)<th scope="col">{{ $nome }}</th>@endforeach</tr></thead>
                    <tbody>
                    @foreach($calendario['semanas'] as $semana)
                        <tr>
                        @foreach($semana as $c)
                            @if($c === null)
                                <td class="ac-cal__vazio"></td>
                            @elseif($c['futuro'])
                                <td class="ac-cal__dia is-futuro"><span>{{ $c['dia'] }}</span></td>
                            @else
                                <td class="ac-cal__dia @if($c['quantidade'] > 0) tem-movimento @endif @if($c['hoje']) is-hoje @endif">
                                    <a href="{{ route('academia.caixa.index', [$academia, 'data' => $c['data']]) }}" @if($c['aberto']) aria-current="date" @endif>
                                        <span>{{ $c['dia'] }}</span>
                                        @if($c['quantidade'] > 0)<small>{{ Dinheiro::compacto($c['valor']) }}<span class="sr-only">, {{ $c['quantidade'] }} {{ $c['quantidade'] === 1 ? 'pagamento' : 'pagamentos' }}</span></small>@endif
                                    </a>
                                </td>
                            @endif
                        @endforeach
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                <form method="get" action="{{ route('academia.caixa.index', $academia) }}" class="ac-cal__ir">
                    <label for="data-caixa">Ir para a data
                        <input id="data-caixa" name="data" type="date" max="{{ now()->toDateString() }}" value="{{ $dia->toDateString() }}" required>
                    </label>
                    <x-ui.button type="submit">Ver o dia</x-ui.button>
                </form>
            </section>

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
