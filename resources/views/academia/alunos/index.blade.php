<x-layouts.app :title="'Alunos'">
    <x-layout.page width="medium">
        <x-layout.stack>
            @include('academia._nav', ['academia' => $academia, 'atual' => 'alunos'])
            <h1>Alunos</h1>
            <x-ui.filter-bar :action="route('academia.alunos.index', $academia)" :clear-url="$busca !== '' ? route('academia.alunos.index', $academia) : null" :count="$alunos->total()" count-singular="aluno" count-plural="alunos" :active="$busca !== ''">
                <label for="q">Nome
                    <input id="q" name="q" type="search" maxlength="80" value="{{ $busca }}">
                </label>
            </x-ui.filter-bar>
            @forelse($alunos as $aluno)
                <x-ui.list-item>
                    <div>
                        <strong>{{ $aluno->nome ?? 'Aluno #'.$aluno->uwata_user_id }}</strong>
                        <div>{{ $aluno->total }} {{ (int) $aluno->total === 1 ? 'matrícula' : 'matrículas' }}, {{ (int) $aluno->ativas }} {{ (int) $aluno->ativas === 1 ? 'ativa' : 'ativas' }}</div>
                    </div>
                    <x-slot:actions><x-ui.button variant="text" size="sm" :icon="false" :href="route('academia.alunos.show', [$academia, $aluno->uwata_user_id])">Ver aluno</x-ui.button></x-slot:actions>
                </x-ui.list-item>
            @empty
                <x-ui.empty title="Nenhum aluno" boxed>Os alunos aparecem aqui depois da primeira matrícula.</x-ui.empty>
            @endforelse
            {{ $alunos->links() }}
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
