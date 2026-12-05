@php use App\Support\Dinheiro; @endphp
<x-layouts.app :title="'Retenção'">
    <x-layout.page width="medium">
        <x-layout.stack>
            <header class="ac-head" data-page-heading>
                <div><h1>Retenção</h1><p class="ac-head__sub">Quem está perto de sair e quanto a base se mantém.</p></div>
            </header>
            <x-ui.stats variant="boxed">
                <x-ui.stat label="Receita mensal recorrente" :value="Dinheiro::formatar($receita)" />
                <x-ui.stat label="Alunos em risco" :value="count($emRisco)" :alert="$emRisco !== []" />
            </x-ui.stats>

            <section class="ac-card ac-pad">
                <h2>Alunos em risco de sair</h2>
                <p>Matrículas ativas sem entrada há {{ $diasSemVir }} dias ou mais. Um contato rápido costuma segurar o aluno.</p>
            </section>
            @if($emRisco !== [])
            <div class="uwata-table-wrap ac-card">
                <table class="uwata-table uwata-table--stack ac-finance">
                    <thead><tr><th scope="col">Aluno</th><th scope="col">Situação</th><th scope="col"><span class="sr-only">Ações</span></th></tr></thead>
                    <tbody>
                    @foreach($emRisco as $linha)
                        <tr>
                            <td data-label="Aluno"><x-ui.pessoa size="sm" :nome="$linha['matricula']->aluno_nome ?? 'Aluno #'.$linha['matricula']->uwata_user_id" /></td>
                            <td data-label="Situação">{{ $linha['nunca_veio'] ? 'Ainda não veio desde a matrícula, há '.$linha['dias'].' dias' : 'Sem vir há '.$linha['dias'].' dias' }}</td>
                            <td data-label="Ações" class="ac-actions-cell">
                                @if($zap = \App\Support\Whatsapp::link($linha['matricula']->telefone, \App\Support\MensagemDeContato::risco($linha['matricula'], $linha['dias'], $academia->nome)))
                                    <a class="ac-link" href="{{ $zap }}" target="_blank" rel="noopener noreferrer">Chamar no WhatsApp<span class="sr-only"> (abre em nova aba)</span></a>
                                @endif
                                <a class="ac-link" href="{{ route('academia.alunos.show', [$academia, $linha['matricula']->uwata_user_id]) }}">Ver aluno</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @else
                <x-ui.empty title="Ninguém em risco" boxed>Todos os alunos ativos vieram nos últimos {{ $diasSemVir }} dias.</x-ui.empty>
            @endif

            <div class="ac-two">
                <section class="ac-card ac-pad">
                    <h2>Quantos ficam, por mês de início</h2>
                    <x-ui.detail-list>
                        @foreach($coortes as $linha)
                            <x-ui.detail :label="$linha['mes']">{{ $linha['iniciadas'] === 0 ? 'Sem matrículas' : $linha['ativas'].' de '.$linha['iniciadas'].' ativas ('.$linha['percentual'].'%)' }}</x-ui.detail>
                        @endforeach
                    </x-ui.detail-list>
                </section>
                <section class="ac-card ac-pad">
                    <h2>Quando o espaço enche, últimos 30 dias</h2>
                    <x-ui.detail-list>
                        @foreach($picos as $dia => $periodos)
                            <x-ui.detail :label="$dia">Manhã {{ $periodos['manha'] }} · Tarde {{ $periodos['tarde'] }} · Noite {{ $periodos['noite'] }}</x-ui.detail>
                        @endforeach
                    </x-ui.detail-list>
                </section>
            </div>
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
