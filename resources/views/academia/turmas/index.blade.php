<x-layouts.app :title="'Turmas'">
    <x-layout.page width="wide">
        <x-layout.stack>
            <header class="ac-head" data-page-heading>
                <div><h1>Turmas</h1><p class="ac-head__sub">Horários com vagas limitadas e lista de espera.</p></div>
                @can('create', \App\Models\Turma::class)<x-ui.button :href="route('academia.turmas.create', $academia)" action="create">Nova turma</x-ui.button>@endcan
            </header>
            @if(session('status'))<x-ui.notice variant="success" live>{{ session('status') }}</x-ui.notice>@endif

            @if($turmas->isNotEmpty())
                <div class="uwata-table-wrap ac-card">
                    <table class="uwata-table uwata-table--stack ac-finance">
                        <thead><tr><th scope="col">Turma</th><th scope="col">Horário</th><th scope="col">Vagas</th><th scope="col">Espera</th><th scope="col">Situação</th><th scope="col"><span class="sr-only">Ações</span></th></tr></thead>
                        <tbody>
                        @foreach($turmas as $t)
                            @php $cheias = $ocupacao[$t->id]['confirmada'] ?? 0; $fila = $ocupacao[$t->id]['espera'] ?? 0; @endphp
                            <tr>
                                <td data-label="Turma"><strong>{{ $t->nome }}</strong><br><span class="ac-sub">{{ $t->filial->nome }}</span></td>
                                <td data-label="Horário">{{ $t->horario() }}</td>
                                <td data-label="Vagas"><x-ui.badge :tone="$cheias >= $t->capacidade ? 'danger' : 'success'">{{ $cheias }} de {{ $t->capacidade }}</x-ui.badge></td>
                                <td data-label="Espera">{{ $fila }}</td>
                                <td data-label="Situação"><x-ui.badge :tone="$t->ativa ? 'success' : 'muted'">{{ $t->ativa ? 'Ativa' : 'Desativada' }}</x-ui.badge></td>
                                <td data-label="Ações" class="ac-actions-cell">
                                    <details class="ac-more">
                                        <summary aria-label="Ações de {{ $t->nome }}">Ações</summary>
                                        <div class="ac-more__menu">
                                            <a href="{{ route('academia.turmas.show', [$academia, $t]) }}">Abrir inscritos</a>
                                            @can('update', $t)
                                                <a href="{{ route('academia.turmas.edit', [$academia, $t]) }}">Editar</a>
                                                <form method="post" action="{{ route('academia.turmas.alternar', [$academia, $t]) }}">@csrf<button type="submit">{{ $t->ativa ? 'Desativar' : 'Reativar' }}</button></form>
                                            @endcan
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <x-ui.empty title="Nenhuma turma cadastrada" boxed>Crie turmas com dia, horário e número de vagas. Quem passar do limite entra na lista de espera.</x-ui.empty>
            @endif
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
