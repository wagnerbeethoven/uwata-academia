<x-layouts.app :title="'Filiais'">
    <x-layout.page width="medium">
        <x-layout.stack>
            @include('academia._nav', ['academia' => $academia, 'atual' => 'filiais'])
            <h1>Filiais</h1>
            <x-layout.actions align="start">
                <x-ui.button :href="route('academia.filiais.create', $academia)" action="create">Nova filial</x-ui.button>
            </x-layout.actions>

            @forelse($filiais as $filial)
                <x-ui.list-item>
                    <div>
                        <strong>{{ $filial->nome }}</strong>
                        @if($filial->endereco)<div>{{ $filial->endereco }}</div>@endif
                    </div>
                    <x-slot:actions>
                        <x-ui.badge :tone="$filial->ativa ? 'success' : 'muted'">{{ $filial->ativa ? 'Ativa' : 'Desativada' }}</x-ui.badge>
                        <x-ui.button variant="secondary" size="sm" :href="route('academia.filiais.edit', [$academia, $filial])" action="edit">Editar</x-ui.button>
                        <form method="post" action="{{ route('academia.filiais.alternar', [$academia, $filial]) }}">
                            @csrf
                            <x-ui.button type="submit" variant="text" size="sm" :action="$filial->ativa ? 'disable' : 'enable'">{{ $filial->ativa ? 'Desativar' : 'Reativar' }}</x-ui.button>
                        </form>
                    </x-slot:actions>
                </x-ui.list-item>
            @empty
                <x-ui.empty title="Nenhuma filial cadastrada" boxed>Cadastre a primeira filial para poder matricular alunos.</x-ui.empty>
            @endforelse
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
