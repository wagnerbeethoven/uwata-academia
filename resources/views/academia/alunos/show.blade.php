@php use App\Support\Dinheiro; use App\Support\Plural; @endphp
<x-layouts.app :title="$nome">
    <x-layout.page width="medium">
        <x-layout.stack>
            <header class="ac-head" data-page-heading>
                <div class="ac-head__pessoa"><x-ui.avatar size="xl" :nome="$nome" /><div><h1>{{ $nome }}</h1><p class="ac-head__sub">Resumo financeiro e de frequência.</p></div></div>
                <x-ui.button variant="secondary" :icon="false" :href="route('academia.alunos.index', $academia)">Voltar</x-ui.button>
            </header>
            <x-ui.stats variant="boxed">
                <x-ui.stat label="Já pago" :value="Dinheiro::formatar($pago)" />
                <x-ui.stat label="Em atraso" :value="Dinheiro::formatar($emAtraso)" :alert="$emAtraso > 0" />
                <x-ui.stat label="Entradas" :value="$entradas" />
                <x-ui.stat label="Última entrada" :value="$ultimaEntrada ? \Illuminate\Support\Carbon::parse($ultimaEntrada)->format('d/m/Y') : '—'" />
            </x-ui.stats>
            <section class="ac-card ac-pad" aria-labelledby="titulo-conquistas">
                <h2 id="titulo-conquistas">Metas e conquistas</h2>
                <p>
                    <strong>{{ $conquistas['semana_atual'] }} de {{ $conquistas['meta'] }}</strong> entradas nesta semana
                    @if($conquistas['semana_atual'] >= $conquistas['meta'])<x-ui.badge tone="success">Meta da semana cumprida</x-ui.badge>@endif
                </p>
                <p class="ac-sub">
                    {{ $conquistas['sequencia'] === 0 ? 'Sem sequência no momento' : Plural::of($conquistas['sequencia'], 'semana seguida', 'semanas seguidas').' cumprindo a meta' }}
                    · melhor sequência: {{ Plural::of($conquistas['melhor_sequencia'], 'semana', 'semanas') }}
                </p>
                @if($conquistas['marcos_entradas'] !== [] || $conquistas['marcos_semanas'] !== [])
                    <p>
                        @foreach($conquistas['marcos_entradas'] as $marco)<x-ui.badge tone="success">{{ $marco }} entradas</x-ui.badge> @endforeach
                        @foreach($conquistas['marcos_semanas'] as $marco)<x-ui.badge tone="info">{{ $marco }} semanas seguidas</x-ui.badge> @endforeach
                    </p>
                @endif
                @if($conquistas['proximo_marco_entradas'] !== null)
                    <p class="ac-sub">Próximo marco: {{ $conquistas['proximo_marco_entradas'] }} entradas, faltam {{ $conquistas['proximo_marco_entradas'] - $conquistas['total'] }}.</p>
                @endif
            </section>
            @if($indicacoes->isNotEmpty())
                <section class="ac-card ac-pad" aria-labelledby="titulo-indicacoes">
                    <h2 id="titulo-indicacoes">Indicações</h2>
                    <p class="ac-sub">{{ Plural::of($indicacoes->count(), 'pessoa indicada', 'pessoas indicadas') }}, {{ $indicacoes->where('status', \App\Enums\InteressadoStatus::Matriculado)->count() }} {{ $indicacoes->where('status', \App\Enums\InteressadoStatus::Matriculado)->count() === 1 ? 'virou aluno' : 'viraram alunos' }}.</p>
                    <ul class="ac-aging">
                        @foreach($indicacoes as $i)
                            <li class="ac-aging__row">
                                <span>{{ $i->nome }} <x-ui.badge :tone="$i->status->tom()">{{ $i->status->rotulo() }}</x-ui.badge>@if($i->beneficio_em) <x-ui.badge tone="success">Benefício dado em {{ $i->beneficio_em->format('d/m/Y') }}</x-ui.badge>@endif</span>
                                @if($i->status === \App\Enums\InteressadoStatus::Matriculado)
                                    <form method="post" action="{{ route('academia.interessados.beneficio', [$academia, $i]) }}">@csrf<button type="submit" class="ac-link">{{ $i->beneficio_em ? 'Desmarcar benefício' : 'Marcar benefício dado' }}</button></form>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
            <h2>Matrículas</h2>
            <div class="uwata-table-wrap ac-card">
                <table class="uwata-table uwata-table--stack ac-finance">
                    <thead><tr><th scope="col">Plano</th><th scope="col">Filial</th><th scope="col" class="is-numeric">Valor</th><th scope="col">Início</th><th scope="col">Situação</th><th scope="col"><span class="sr-only">Ações</span></th></tr></thead>
                    <tbody>
                    @foreach($matriculas as $matricula)
                        <tr>
                            <td data-label="Plano"><strong>{{ $matricula->plano?->nome }}</strong></td>
                            <td data-label="Filial">{{ $matricula->filial?->nome }}</td>
                            <td data-label="Valor" class="is-numeric">{{ Dinheiro::formatar($matricula->preco_centavos) }}</td>
                            <td data-label="Início">{{ $matricula->inicio->format('d/m/Y') }}</td>
                            <td data-label="Situação"><x-ui.badge :tone="$matricula->status->value === 'ativa' ? 'success' : 'muted'">{{ $matricula->status->rotulo() }}</x-ui.badge></td>
                            <td data-label="Ações" class="ac-actions-cell"><a class="ac-link" href="{{ route('academia.matriculas.show', [$academia, $matricula]) }}">Detalhes</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
