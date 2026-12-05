<x-layouts.app :title="'Serviços'">
    <x-layout.page width="medium">
        <x-layout.stack>
            <header class="ac-head" data-page-heading>
                <div><h1>Serviços</h1><p class="ac-head__sub">O que a academia oferece e pode entrar nos planos.</p></div>
                <x-ui.button :href="route('academia.servicos.create', $academia)" action="create">Novo serviço</x-ui.button>
            </header>

            @if($servicos->isNotEmpty())
            <div class="uwata-table-wrap ac-card">
                <table class="uwata-table uwata-table--stack ac-finance">
                    <thead><tr><th scope="col">Serviço</th><th scope="col">Situação</th><th scope="col"><span class="sr-only">Ações</span></th></tr></thead>
                    <tbody>
                    @foreach($servicos as $servico)
                        <tr>
                            <td data-label="Serviço"><strong>{{ $servico->nome }}</strong></td>
                            <td data-label="Situação"><x-ui.badge :tone="$servico->ativo ? 'success' : 'muted'">{{ $servico->ativo ? 'Ativo' : 'Desativado' }}</x-ui.badge></td>
                            <td data-label="Ações" class="ac-actions-cell">
                                <details class="ac-more">
                                    <summary aria-label="Ações de {{ $servico->nome }}">Ações</summary>
                                    <div class="ac-more__menu">
                                        <a href="{{ route('academia.servicos.edit', [$academia, $servico]) }}">Editar</a>
                                        <form method="post" action="{{ route('academia.servicos.alternar', [$academia, $servico]) }}">@csrf<button type="submit">{{ $servico->ativo ? 'Desativar' : 'Reativar' }}</button></form>
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @else
                <x-ui.empty title="Nenhum serviço cadastrado" boxed>Cadastre o que a academia oferece, como musculação ou aulas coletivas, para incluir nos planos.</x-ui.empty>
            @endif
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
