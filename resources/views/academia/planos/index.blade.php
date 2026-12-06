@php use App\Enums\PlanoStatus; use App\Support\Dinheiro; @endphp
<x-layouts.app :title="'Planos'">
    <x-layout.page width="medium">
        <x-layout.stack>
            <header class="ac-head" data-page-heading>
                <div><h1>Planos</h1><p class="ac-head__sub">O que a academia vende e por quanto.</p></div>
                <x-ui.button :href="route('academia.planos.create', $academia)" action="create">Novo plano</x-ui.button>
            </header>

            @if($planos->isNotEmpty())
            <div class="uwata-table-wrap ac-card">
                <table class="uwata-table uwata-table--stack ac-finance">
                    <thead><tr><th scope="col">Plano</th><th scope="col">Inclui</th><th scope="col">Ciclo</th><th scope="col" class="is-numeric">Preço</th><th scope="col">Situação</th><th scope="col"><span class="sr-only">Ações</span></th></tr></thead>
                    <tbody>
                    @foreach($planos as $plano)
                        @php $ativo = $plano->status === PlanoStatus::Ativo; @endphp
                        <tr>
                            <td data-label="Plano"><strong>{{ $plano->nome }}</strong></td>
                            <td data-label="Inclui">{{ $plano->servicos->isNotEmpty() ? 'Inclui: '.$plano->servicos->pluck('nome')->implode(', ') : '—' }}</td>
                            <td data-label="Ciclo">{{ $plano->ciclo->rotulo() }}</td>
                            <td data-label="Preço" class="is-numeric">{{ Dinheiro::formatar($plano->preco_centavos) }}</td>
                            <td data-label="Situação"><x-ui.badge :tone="$ativo ? 'success' : 'muted'">{{ $ativo ? 'Ativo' : 'Arquivado' }}</x-ui.badge></td>
                            <td data-label="Ações" class="ac-actions-cell">
                                <details class="ac-more">
                                    <summary aria-label="Ações de {{ $plano->nome }}">Ações</summary>
                                    <div class="ac-more__menu">
                                        <a href="{{ route('academia.planos.edit', [$academia, $plano]) }}">Editar</a>
                                        <a href="{{ route('academia.planos.reajuste.edit', [$academia, $plano]) }}">Reajustar preço</a>
                                        <form method="post" action="{{ route('academia.planos.alternar', [$academia, $plano]) }}">@csrf<button type="submit">{{ $ativo ? 'Arquivar' : 'Reativar' }}</button></form>
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @else
                <x-ui.empty title="Nenhum plano cadastrado" boxed>Cadastre um plano para poder matricular alunos.</x-ui.empty>
            @endif
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
