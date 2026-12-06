<x-layouts.app :title="'Atividade'">
    <x-layout.page width="medium">
        <x-layout.stack>
            <header class="ac-head" data-page-heading>
                <div><h1>Atividade</h1><p class="ac-head__sub">Quem fez o quê na academia, do mais recente para o mais antigo.</p></div>
            </header>
            <x-ui.tabs label="Filtrar por área">
                <x-ui.tab :href="route('academia.atividade.index', $academia)" :active="$area === ''">Tudo</x-ui.tab>
                @foreach($areas as $chave => $rotulo)
                    <x-ui.tab :href="route('academia.atividade.index', ['academia' => $academia, 'area' => $chave])" :active="$area === $chave">{{ $rotulo }}</x-ui.tab>
                @endforeach
            </x-ui.tabs>
            @if($eventos->isNotEmpty())
            <div class="uwata-table-wrap ac-card">
                <table class="uwata-table uwata-table--stack ac-finance">
                    <thead><tr><th scope="col">Quando</th><th scope="col">O quê</th><th scope="col">Quem</th></tr></thead>
                    <tbody>
                    @foreach($eventos as $evento)
                        <tr>
                            <td data-label="Quando">{{ $evento->created_at->format('d/m/Y H:i') }}</td>
                            <td data-label="O quê">{{ \App\Support\AtividadeLegivel::frase($evento->acao) }}</td>
                            <td data-label="Quem">{{ $evento->ator_id ? ($atores[$evento->ator_id] ?? 'Pessoa removida') : 'Sistema' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $eventos->links() }}
            @else
                <x-ui.empty title="Nada por aqui ainda" boxed>As ações da equipe aparecem aqui conforme acontecem.</x-ui.empty>
            @endif
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
