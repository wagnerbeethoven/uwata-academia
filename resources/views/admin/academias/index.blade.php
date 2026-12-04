<x-layouts.app :title="'Academias'">
    <x-layout.page width="medium">
        <x-layout.stack>
            <h1>Academias</h1>
            <x-layout.actions align="start">
                <x-ui.button href="{{ route('admin.academias.create') }}" action="create">Nova academia</x-ui.button>
            </x-layout.actions>

            @forelse($academias as $academia)
                <x-ui.list-item :href="route('admin.academias.edit', $academia)">
                    <div>
                        <strong>{{ $academia->nome }}</strong>
                        <div>{{ $academia->slug }}</div>
                    </div>
                    <x-slot:actions>
                        <x-ui.badge :tone="$academia->estaAtiva() ? 'success' : 'warning'">{{ $academia->estaAtiva() ? 'Ativa' : 'Suspensa' }}</x-ui.badge>
                    </x-slot:actions>
                </x-ui.list-item>
            @empty
                <x-ui.empty title="Nenhuma academia cadastrada" boxed>
                    Cadastre a primeira academia para começar.
                </x-ui.empty>
            @endforelse

            {{ $academias->links() }}
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
