<x-layouts.app :title="'Professores'">
    <x-layout.page width="medium">
        <x-layout.stack>
            <header class="ac-head" data-page-heading>
                <div><h1>Professores</h1><p class="ac-head__sub">Quem acompanha os alunos no Uwata.</p></div>
                <x-ui.button :href="route('academia.professores.create', $academia)" action="create">Adicionar professor</x-ui.button>
            </header>

            @if($professores->isNotEmpty())
            <div class="uwata-table-wrap ac-card">
                <table class="uwata-table uwata-table--stack ac-finance">
                    <thead><tr><th scope="col">Professor</th><th scope="col">Situação</th><th scope="col"><span class="sr-only">Ações</span></th></tr></thead>
                    <tbody>
                    @foreach($professores as $professor)
                        <tr>
                            <td data-label="Professor"><x-ui.pessoa size="sm" :nome="$professor->nome" :href="route('academia.professores.show', [$academia, $professor])" /></td>
                            <td data-label="Situação"><x-ui.badge :tone="$professor->ativo ? 'success' : 'muted'">{{ $professor->ativo ? 'Ativo' : 'Desativado' }}</x-ui.badge></td>
                            <td data-label="Ações" class="ac-actions-cell">
                                <details class="ac-more">
                                    <summary aria-label="Ações de {{ $professor->nome }}">Ações</summary>
                                    <div class="ac-more__menu">
                                        <a href="{{ route('academia.professores.show', [$academia, $professor]) }}">Ver alunos</a>
                                        <form method="post" action="{{ route('academia.professores.alternar', [$academia, $professor]) }}">@csrf<button type="submit">{{ $professor->ativo ? 'Desativar' : 'Reativar' }}</button></form>
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @else
                <x-ui.empty title="Nenhum professor na academia" boxed>Adicione um professor que já tenha conta no Uwata.</x-ui.empty>
            @endif
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
