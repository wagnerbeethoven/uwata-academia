<x-layouts.app :title="$turma->nome">
    <x-layout.page width="wide">
        <x-layout.stack>
            <header class="ac-head" data-page-heading>
                <div><h1>{{ $turma->nome }}</h1><p class="ac-head__sub">{{ $turma->horario() }} · {{ $turma->filial->nome }} · {{ $confirmadas->count() }} de {{ $turma->capacidade }} vagas</p></div>
                <x-ui.button variant="secondary" :icon="false" :href="route('academia.turmas.index', $academia)">Voltar às turmas</x-ui.button>
            </header>
            @if(session('status'))<x-ui.notice variant="success" live>{{ session('status') }}</x-ui.notice>@endif
            @if($zap)<p><a class="ac-link" href="{{ $zap }}" rel="noopener noreferrer" target="_blank">Avisar no WhatsApp quem foi confirmado</a></p>@endif
            <x-ui.form-errors :errors="$errors" />

            @can('inscrever', $turma)
                @if($turma->ativa)
                    <section class="ac-card ac-pad">
                        <h2>Inscrever aluno</h2>
                        @if($candidatas->isEmpty())
                            <p class="ac-sub">Todos os alunos com matrícula ativa já estão nesta turma.</p>
                        @else
                            <form method="post" action="{{ route('academia.turmas.inscrever', [$academia, $turma]) }}" class="uwata-stack-form">
                                @csrf
                                <label for="matricula_id">Aluno
                                    <select id="matricula_id" name="matricula_id" required>
                                        @foreach($candidatas as $m)
                                            <option value="{{ $m->id }}">{{ $m->aluno_nome ?? 'Aluno #'.$m->uwata_user_id }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <p class="ac-sub">{{ $confirmadas->count() >= $turma->capacidade ? 'A turma está cheia: o aluno entra na lista de espera.' : (($livres = $turma->capacidade - $confirmadas->count()) === 1 ? '1 vaga livre.' : $livres.' vagas livres.') }}</p>
                                <x-layout.actions align="start"><x-ui.button type="submit" action="save">Inscrever</x-ui.button></x-layout.actions>
                            </form>
                        @endif
                    </section>
                @endif
            @endcan

            <div class="ac-split">
                @foreach([['Confirmados', $confirmadas, false], ['Lista de espera', $espera, true]] as [$titulo, $lista, $ehEspera])
                    <section class="ac-card ac-pad">
                        <h2>{{ $titulo }} ({{ $lista->count() }})</h2>
                        @if($lista->isEmpty())
                            <p class="ac-sub">{{ $ehEspera ? 'Ninguém esperando vaga.' : 'Ninguém inscrito ainda.' }}</p>
                        @else
                            <ol class="ac-aging">
                                @foreach($lista as $i)
                                    <li class="ac-aging__row">
                                        <span>{{ $ehEspera ? $loop->iteration.'º · ' : '' }}{{ $i->matricula->aluno_nome ?? 'Aluno #'.$i->matricula->uwata_user_id }}</span>
                                        @can('inscrever', $turma)
                                            <form method="post" action="{{ route('academia.turmas.sair', [$academia, $turma, $i]) }}">@csrf @method('DELETE')<button type="submit" class="ac-link">Retirar</button></form>
                                        @endcan
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </section>
                @endforeach
            </div>
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
