<x-layouts.app :title="$professor->nome">
    <x-layout.page width="medium">
        <x-layout.stack>
            @include('academia._nav', ['academia' => $academia, 'atual' => 'professores'])
            <h1>{{ $professor->nome }}</h1>
            @if($alunos === null)
                <x-ui.notice variant="warning">Não foi possível consultar os alunos no Uwata agora. Tente de novo em instantes.</x-ui.notice>
            @else
                <p>{{ $alunos['total'] }} {{ $alunos['total'] === 1 ? 'aluno com vínculo ativo' : 'alunos com vínculo ativo' }} no Uwata.</p>
                @forelse($alunos['alunos'] as $aluno)
                    <x-ui.list-item>
                        <div><strong>{{ $aluno['user']->name }}</strong></div>
                        <x-slot:actions>
                            @if(isset($diasSemVir[$aluno['user']->id]))
                                <x-ui.badge :tone="$diasSemVir[$aluno['user']->id] >= $limiteRisco ? 'danger' : 'muted'">{{ $diasSemVir[$aluno['user']->id] >= $limiteRisco ? 'Sem vir há '.$diasSemVir[$aluno['user']->id].' dias' : 'Veio há '.$diasSemVir[$aluno['user']->id].' '.($diasSemVir[$aluno['user']->id] === 1 ? 'dia' : 'dias') }}</x-ui.badge>
                            @endif
                            <x-ui.badge :tone="in_array($aluno['user']->id, $matriculados, true) ? 'success' : 'muted'">{{ in_array($aluno['user']->id, $matriculados, true) ? 'Matriculado' : 'Sem matrícula' }}</x-ui.badge>
                        </x-slot:actions>
                    </x-ui.list-item>
                @empty
                    <x-ui.empty title="Nenhum aluno vinculado" boxed>Este professor ainda não tem alunos no Uwata.</x-ui.empty>
                @endforelse
            @endif
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
