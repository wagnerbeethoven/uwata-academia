<x-layouts.app :title="$professor->nome">
    <x-layout.page width="medium">
        <x-layout.stack>
            <header class="ac-head" data-page-heading>
                <div class="ac-head__pessoa"><x-ui.avatar size="xl" :nome="$professor->nome" /><div><h1>{{ $professor->nome }}</h1>
                    @if($alunos !== null)<p class="ac-head__sub">{{ $alunos['total'] }} {{ $alunos['total'] === 1 ? 'aluno com vínculo ativo' : 'alunos com vínculo ativo' }} no Uwata.</p>@endif
                </div></div>
                <x-ui.button variant="secondary" :icon="false" :href="route('academia.professores.index', $academia)">Voltar</x-ui.button>
            </header>
            @if($alunos === null)
                <x-ui.notice variant="warning">Não foi possível consultar os alunos no Uwata agora. Tente de novo em instantes.</x-ui.notice>
            @elseif(count($alunos['alunos']) > 0)
            <div class="uwata-table-wrap ac-card">
                <table class="uwata-table uwata-table--stack ac-finance">
                    <thead><tr><th scope="col">Aluno</th><th scope="col">Frequência</th><th scope="col">Matrícula</th></tr></thead>
                    <tbody>
                    @foreach($alunos['alunos'] as $aluno)
                        @php $dias = $diasSemVir[$aluno['user']->id] ?? null; $matriculado = in_array($aluno['user']->id, $matriculados, true); @endphp
                        <tr>
                            <td data-label="Aluno"><x-ui.pessoa size="sm" :nome="$aluno['user']->name" /></td>
                            <td data-label="Frequência">
                                @if($dias !== null)
                                    <x-ui.badge :tone="$dias >= $limiteRisco ? 'danger' : 'muted'">{{ $dias >= $limiteRisco ? 'Sem vir há '.$dias.' dias' : 'Veio há '.$dias.' '.($dias === 1 ? 'dia' : 'dias') }}</x-ui.badge>
                                @else — @endif
                            </td>
                            <td data-label="Matrícula"><x-ui.badge :tone="$matriculado ? 'success' : 'muted'">{{ $matriculado ? 'Matriculado' : 'Sem matrícula' }}</x-ui.badge></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @else
                <x-ui.empty title="Nenhum aluno vinculado" boxed>Este professor ainda não tem alunos no Uwata.</x-ui.empty>
            @endif
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
