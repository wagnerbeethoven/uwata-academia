<x-layouts.app :title="'Professores'">
    <x-layout.page width="medium">
        <x-layout.stack>
            @include('academia._nav', ['academia' => $academia, 'atual' => 'professores'])
            <h1>Professores</h1>
            <x-layout.actions align="start">
                <x-ui.button :href="route('academia.professores.create', $academia)" action="create">Adicionar professor</x-ui.button>
            </x-layout.actions>

            @forelse($professores as $professor)
                <x-ui.list-item>
                    <div><strong>{{ $professor->nome }}</strong></div>
                    <x-slot:actions>
                        <x-ui.badge :tone="$professor->ativo ? 'success' : 'muted'">{{ $professor->ativo ? 'Ativo' : 'Desativado' }}</x-ui.badge>
                        <x-ui.button variant="secondary" size="sm" :href="route('academia.professores.show', [$academia, $professor])" :icon="false">Ver alunos</x-ui.button>
                        <form method="post" action="{{ route('academia.professores.alternar', [$academia, $professor]) }}">
                            @csrf
                            <x-ui.button type="submit" variant="text" size="sm" :action="$professor->ativo ? 'disable' : 'enable'">{{ $professor->ativo ? 'Desativar' : 'Reativar' }}</x-ui.button>
                        </form>
                    </x-slot:actions>
                </x-ui.list-item>
            @empty
                <x-ui.empty title="Nenhum professor na academia" boxed>Adicione um professor que já tenha conta no {{ config('app.name') }}.</x-ui.empty>
            @endforelse
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
