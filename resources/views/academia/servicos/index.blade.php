<x-layouts.app :title="'Serviços'">
    <x-layout.page width="medium">
        <x-layout.stack>
            @include('academia._nav', ['academia' => $academia, 'atual' => 'servicos'])
            <h1>Serviços</h1>
            <x-layout.actions align="start">
                <x-ui.button :href="route('academia.servicos.create', $academia)" action="create">Novo serviço</x-ui.button>
            </x-layout.actions>

            @forelse($servicos as $servico)
                <x-ui.list-item>
                    <div><strong>{{ $servico->nome }}</strong></div>
                    <x-slot:actions>
                        <x-ui.badge :tone="$servico->ativo ? 'success' : 'muted'">{{ $servico->ativo ? 'Ativo' : 'Desativado' }}</x-ui.badge>
                        <x-ui.button variant="secondary" size="sm" :href="route('academia.servicos.edit', [$academia, $servico])" action="edit">Editar</x-ui.button>
                        <form method="post" action="{{ route('academia.servicos.alternar', [$academia, $servico]) }}">
                            @csrf
                            <x-ui.button type="submit" variant="text" size="sm" :action="$servico->ativo ? 'disable' : 'enable'">{{ $servico->ativo ? 'Desativar' : 'Reativar' }}</x-ui.button>
                        </form>
                    </x-slot:actions>
                </x-ui.list-item>
            @empty
                <x-ui.empty title="Nenhum serviço cadastrado" boxed>Cadastre o que a academia oferece, como musculação ou aulas coletivas, para incluir nos planos.</x-ui.empty>
            @endforelse
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
