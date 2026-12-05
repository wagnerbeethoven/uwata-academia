<x-layouts.app :title="'Filiais'">
    <x-layout.page width="medium">
        <x-layout.stack>
            <header class="ac-head" data-page-heading>
                <div><h1>Filiais</h1><p class="ac-head__sub">Unidades onde os alunos treinam.</p></div>
                <x-ui.button :href="route('academia.filiais.create', $academia)" action="create">Nova filial</x-ui.button>
            </header>

            @if($filiais->isNotEmpty())
            <div class="uwata-table-wrap ac-card">
                <table class="uwata-table uwata-table--stack ac-finance">
                    <thead><tr><th scope="col">Filial</th><th scope="col">Endereço</th><th scope="col">Situação</th><th scope="col"><span class="sr-only">Ações</span></th></tr></thead>
                    <tbody>
                    @foreach($filiais as $filial)
                        <tr>
                            <td data-label="Filial"><strong>{{ $filial->nome }}</strong></td>
                            <td data-label="Endereço">{{ $filial->endereco ?: '—' }}</td>
                            <td data-label="Situação"><x-ui.badge :tone="$filial->ativa ? 'success' : 'muted'">{{ $filial->ativa ? 'Ativa' : 'Desativada' }}</x-ui.badge></td>
                            <td data-label="Ações" class="ac-actions-cell">
                                <details class="ac-more">
                                    <summary aria-label="Ações de {{ $filial->nome }}">Ações</summary>
                                    <div class="ac-more__menu">
                                        <a href="{{ route('academia.filiais.edit', [$academia, $filial]) }}">Editar</a>
                                        <form method="post" action="{{ route('academia.filiais.alternar', [$academia, $filial]) }}">@csrf<button type="submit">{{ $filial->ativa ? 'Desativar' : 'Reativar' }}</button></form>
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @else
                <x-ui.empty title="Nenhuma filial cadastrada" boxed>Cadastre a primeira filial para poder matricular alunos.</x-ui.empty>
            @endif
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
