@php use App\Enums\MatriculaStatus; use App\Support\Dinheiro; @endphp
<x-layouts.app :title="'Matrículas'">
    <x-layout.page width="medium">
        <x-layout.stack>
            <header class="ac-head" data-page-heading>
                <div><h1>Matrículas</h1><p class="ac-head__sub">Quem treina, em qual plano e até quando.</p></div>
                <x-layout.actions>
                    @can('exportar', \App\Models\Matricula::class)<x-ui.button variant="secondary" :icon="false" :href="route('academia.matriculas.exportar', array_filter(['situacao' => $situacao?->value, 'academia' => $academia]))">Baixar CSV</x-ui.button>@endcan
                    <x-ui.button :href="route('academia.matriculas.create', $academia)" action="create">Nova matrícula</x-ui.button>
                </x-layout.actions>
            </header>

            <x-ui.filter-bar :action="route('academia.matriculas.index', $academia)" :clear-url="$filtrado ? route('academia.matriculas.index', $academia) : null" :count="$matriculas->total()" count-singular="matrícula" count-plural="matrículas" :active="$filtrado">
                <label for="q">Aluno
                    <input id="q" name="q" type="search" maxlength="80" value="{{ $busca }}">
                </label>
                <label for="situacao">Situação
                    <select id="situacao" name="situacao">
                        <option value="">Todas</option>
                        @foreach(MatriculaStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected($situacao === $status)>{{ $status->rotulo() }}</option>
                        @endforeach
                    </select>
                </label>
                <label for="atraso" class="uwata-check">
                    <input id="atraso" name="atraso" type="checkbox" value="1" @checked($soAtraso)> Só em atraso
                </label>
            </x-ui.filter-bar>

            @if($matriculas->isNotEmpty())
            <div class="uwata-table-wrap ac-card">
                <table class="uwata-table uwata-table--stack">
                    <thead><tr><th scope="col">Aluno</th><th scope="col">Plano</th><th scope="col">Filial</th><th scope="col" class="is-numeric">Valor</th><th scope="col">Vence</th><th scope="col">Situação</th><th scope="col"><span class="sr-only">Ações</span></th></tr></thead>
                    <tbody>
                    @foreach($matriculas as $matricula)
                        @php
                            $tom = match ($matricula->status) {
                                MatriculaStatus::Ativa => 'success',
                                MatriculaStatus::Pendente, MatriculaStatus::Suspensa => 'warning',
                                default => 'muted',
                            };
                        @endphp
                        <tr>
                            <td data-label="Aluno"><x-ui.pessoa size="sm" :nome="$matricula->aluno_nome ?? 'Aluno #'.$matricula->uwata_user_id" :href="route('academia.matriculas.show', [$academia, $matricula])" /></td>
                            <td data-label="Plano">{{ $matricula->plano?->nome }}</td>
                            <td data-label="Filial">{{ $matricula->filial?->nome }}</td>
                            <td data-label="Valor" class="is-numeric">{{ Dinheiro::formatar($matricula->preco_centavos) }}</td>
                            <td data-label="Vence">{{ $matricula->fim?->format('d/m/Y') ?? '—' }}</td>
                            <td data-label="Situação"><span class="ac-badges"><x-ui.badge :tone="$tom">{{ $matricula->status->rotulo() }}</x-ui.badge>@if($matricula->em_atraso)<x-ui.badge tone="danger">Em atraso</x-ui.badge>@endif</span></td>
                            <td data-label="Ações" class="ac-actions-cell">
                                <details class="ac-more">
                                    <summary aria-label="Ações de {{ $matricula->aluno_nome ?? 'aluno' }}">Ações</summary>
                                    <div class="ac-more__menu">
                                        <a href="{{ route('academia.matriculas.show', [$academia, $matricula]) }}">Detalhes</a>
                                        @if($matricula->status === MatriculaStatus::Ativa && $matricula->fim && auth()->user()->can('update', $matricula))
                                            <form method="post" action="{{ route('academia.matriculas.renovar', [$academia, $matricula]) }}">@csrf<button type="submit">Renovar</button></form>
                                        @endif
                                        @if($matricula->status->podeIrPara(MatriculaStatus::Suspensa) && auth()->user()->can('update', $matricula))
                                            <form method="post" action="{{ route('academia.matriculas.suspender', [$academia, $matricula]) }}">@csrf<button type="submit">Suspender</button></form>
                                        @endif
                                        @if($matricula->status === MatriculaStatus::Suspensa && auth()->user()->can('update', $matricula))
                                            <form method="post" action="{{ route('academia.matriculas.reativar', [$academia, $matricula]) }}">@csrf<button type="submit">Reativar</button></form>
                                        @endif
                                        @if($matricula->status->podeIrPara(MatriculaStatus::Cancelada) && auth()->user()->can('update', $matricula))
                                            <form method="post" action="{{ route('academia.matriculas.cancelar', [$academia, $matricula]) }}">@csrf<button type="submit" class="is-danger">Cancelar matrícula</button></form>
                                        @endif
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @else
                @if($filtrado)
                    <x-ui.empty title="Nenhuma matrícula com esses filtros" boxed>Tente outro nome ou limpe os filtros.</x-ui.empty>
                @else
                    <x-ui.empty title="Nenhuma matrícula ainda" boxed>Cadastre uma filial e um plano, depois matricule o primeiro aluno.</x-ui.empty>
                @endif
            @endif

            {{ $matriculas->links() }}
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
