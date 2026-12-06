<x-layouts.app :title="'Alunos'">
    <x-layout.page width="medium">
        <x-layout.stack>
            <header class="ac-head" data-page-heading>
                <div><h1>Alunos</h1><p class="ac-head__sub">Todos que já tiveram matrícula na academia.</p></div>
            </header>
            <x-ui.filter-bar :action="route('academia.alunos.index', $academia)" :clear-url="$busca !== '' ? route('academia.alunos.index', $academia) : null" :count="$alunos->total()" count-singular="aluno" count-plural="alunos" :active="$busca !== ''">
                <label for="q">Nome
                    <input id="q" name="q" type="search" maxlength="80" value="{{ $busca }}">
                </label>
            </x-ui.filter-bar>
            @if($alunos->isNotEmpty())
            <div class="uwata-table-wrap ac-card">
                <table class="uwata-table uwata-table--stack ac-finance">
                    <thead><tr><th scope="col">Aluno</th><th scope="col">Matrículas</th><th scope="col"><span class="sr-only">Ações</span></th></tr></thead>
                    <tbody>
                    @foreach($alunos as $aluno)
                        <tr>
                            <td data-label="Aluno"><x-ui.pessoa size="sm" :nome="$aluno->nome ?? 'Aluno #'.$aluno->uwata_user_id" :href="route('academia.alunos.show', [$academia, $aluno->uwata_user_id])" /></td>
                            <td data-label="Matrículas">{{ $aluno->total }} {{ (int) $aluno->total === 1 ? 'matrícula' : 'matrículas' }} no total ({{ (int) $aluno->ativas }} {{ (int) $aluno->ativas === 1 ? 'ativa' : 'ativas' }} agora)</td>
                            <td data-label="Ações" class="ac-actions-cell"><a class="ac-link" href="{{ route('academia.alunos.show', [$academia, $aluno->uwata_user_id]) }}">Ver aluno</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @else
                <x-ui.empty title="Nenhum aluno" boxed>Os alunos aparecem aqui depois da primeira matrícula.</x-ui.empty>
            @endif
            {{ $alunos->links() }}
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
