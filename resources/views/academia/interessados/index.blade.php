@php use App\Enums\InteressadoStatus; @endphp
<x-layouts.app :title="'Interessados'">
    <x-layout.page width="wide">
        <x-layout.stack>
            <header class="ac-head" data-page-heading>
                <div><h1>Interessados</h1><p class="ac-head__sub">Quem pediu informação ou marcou aula experimental, até virar aluno.</p></div>
                <x-ui.button :href="route('academia.interessados.create', $academia)" action="create">Novo interessado</x-ui.button>
            </header>

            @if(session('status'))<x-ui.notice variant="success" live>{{ session('status') }}</x-ui.notice>@endif
            <x-ui.form-errors :errors="$errors" />

            <section class="ac-kpis" aria-label="Resumo do funil">
                <div class="ac-kpi"><span class="ac-kpi__label">No funil</span><strong class="ac-kpi__value">{{ $total - ($porSituacao[InteressadoStatus::Matriculado->value] ?? 0) - ($porSituacao[InteressadoStatus::Perdido->value] ?? 0) }}</strong><span class="ac-kpi__note">Em andamento, de {{ $total }} cadastrados</span></div>
                <div class="ac-kpi"><span class="ac-kpi__label">Aulas marcadas</span><strong class="ac-kpi__value">{{ $porSituacao[InteressadoStatus::AulaAgendada->value] ?? 0 }}</strong><span class="ac-kpi__note">Aguardando a pessoa vir</span></div>
                <div class="ac-kpi"><span class="ac-kpi__label">Conversão</span><strong class="ac-kpi__value">{{ $conversao !== null ? number_format($conversao, 1, ',', '.').'%' : '—' }}</strong><span class="ac-kpi__note">{{ $matriculados }} {{ $matriculados === 1 ? 'virou aluno' : 'viraram alunos' }}</span></div>
            </section>

            <nav class="ac-tabs" aria-label="Filtrar por situação">
                <a class="ac-link" href="{{ route('academia.interessados.index', $academia) }}" @if(! $situacao) aria-current="page" @endif>Todos</a>
                @foreach(InteressadoStatus::cases() as $caso)
                    <a class="ac-link" href="{{ route('academia.interessados.index', [$academia, 'situacao' => $caso->value]) }}" @if($situacao === $caso) aria-current="page" @endif>{{ $caso->rotulo() }} ({{ $porSituacao[$caso->value] ?? 0 }})</a>
                @endforeach
            </nav>

            @if($interessados->isNotEmpty())
                <div class="uwata-table-wrap ac-card">
                    <table class="uwata-table uwata-table--stack ac-finance">
                        <thead><tr><th scope="col">Nome</th><th scope="col">Origem</th><th scope="col">Situação</th><th scope="col">Aula</th><th scope="col"><span class="sr-only">Ações</span></th></tr></thead>
                        <tbody>
                        @foreach($interessados as $i)
                            <tr>
                                <td data-label="Nome"><strong>{{ $i->nome }}</strong>@if($i->filial)<br><span class="ac-sub">{{ $i->filial->nome }}</span>@endif</td>
                                <td data-label="Origem">{{ $i->origem->rotulo() }}</td>
                                <td data-label="Situação"><x-ui.badge :tone="$i->status->tom()">{{ $i->status->rotulo() }}</x-ui.badge>@if($i->motivo_perda)<br><span class="ac-sub">{{ $i->motivo_perda }}</span>@endif</td>
                                <td data-label="Aula">{{ $i->aula_em?->format('d/m H:i') ?? '—' }}</td>
                                <td data-label="Ações" class="ac-actions-cell">
                                    <details class="ac-more">
                                        <summary aria-label="Ações de {{ $i->nome }}">Ações</summary>
                                        <div class="ac-more__menu">
                                            <a href="{{ route('academia.interessados.edit', [$academia, $i]) }}">Abrir e editar</a>
                                            @if(($zap = \App\Support\Whatsapp::link($i->telefone, 'Oi, '.$i->nome.'! Aqui é da '.$academia->nome.'. Vi que você se interessou pela academia. Posso te ajudar?')))<a href="{{ $zap }}" rel="noopener noreferrer" target="_blank">Chamar no WhatsApp</a>@endif
                                            @unless($i->status->encerrado())
                                                <a href="{{ route('academia.matriculas.create', [$academia, 'email_aluno' => $i->email]) }}">Matricular</a>
                                            @endunless
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $interessados->links() }}
            @else
                <x-ui.empty title="Nenhum interessado aqui" boxed>Cadastre quem pediu informação ou marcou uma aula experimental para não perder o contato.</x-ui.empty>
            @endif
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
