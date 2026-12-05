@php use App\Support\Dinheiro; @endphp
<x-layouts.app :title="'Painel'">
    <x-layout.page width="medium">
        <x-layout.stack>
            <header class="ac-head"><div><h1>Painel</h1><p class="ac-head__sub">{{ $academia->nome }} · visão de hoje</p></div>
                <x-layout.actions align="start">
                    <x-ui.button variant="secondary" :icon="false" :href="route('academia.presencas.index', $academia)">Registrar entrada</x-ui.button>
                    <x-ui.button :href="route('academia.matriculas.create', $academia)" action="create">Nova matrícula</x-ui.button>
                </x-layout.actions>
            </header>
            @if($emRisco > 0)
                <x-ui.notice variant="warning">{{ $emRisco }} {{ $emRisco === 1 ? 'aluno ativo está' : 'alunos ativos estão' }} sem vir há duas semanas ou mais. <a href="{{ route('academia.retencao.index', $academia) }}">Ver quem são</a></x-ui.notice>
            @endif
            @if($cobrancasEmAtraso > 0)
                <x-ui.notice variant="warning">{{ $cobrancasEmAtraso }} {{ $cobrancasEmAtraso === 1 ? 'cobrança em atraso' : 'cobranças em atraso' }}, somando {{ Dinheiro::formatar($valorEmAtraso) }}. <a href="{{ route('academia.cobrancas.index', [$academia, 'situacao' => 'atraso']) }}">Ver cobranças</a></x-ui.notice>
            @endif
            <x-ui.stats variant="boxed">
                <x-ui.stat label="Matrículas ativas" :value="$ativas" />
                <x-ui.stat label="Vencem em 30 dias" :value="$vencendo" />
                <x-ui.stat label="Entradas hoje" :value="$entradasHoje" />
                <x-ui.stat label="Recebido no mês" :value="Dinheiro::formatar($recebidoNoMes)" />
                <x-ui.stat label="Em atraso" :value="Dinheiro::formatar($valorEmAtraso)" :alert="$cobrancasEmAtraso > 0" />
                <x-ui.stat label="Receita mensal recorrente" :value="Dinheiro::formatar($receitaRecorrente)" />
                <x-ui.stat label="Alunos em risco" :value="$emRisco" :alert="$emRisco > 0" />
            </x-ui.stats>


            <div class="ac-two">
            <section class="ac-card ac-pad"><h2>Próximos vencimentos</h2>
            @forelse($proximosVencimentos as $matricula)
                <x-ui.list-item>
                    <div><strong>{{ $matricula->aluno_nome ?? 'Aluno #'.$matricula->uwata_user_id }}</strong><div>Vence {{ $matricula->fim->format('d/m/Y') }}</div></div>
                    <x-slot:actions><x-ui.button variant="text" size="sm" :icon="false" :href="route('academia.matriculas.show', [$academia, $matricula])">Detalhes</x-ui.button></x-slot:actions>
                </x-ui.list-item>
            @empty
                <x-ui.empty title="Nenhum vencimento à vista" boxed>As matrículas ativas com data final aparecem aqui.</x-ui.empty>
            @endforelse

            </section>
            <section class="ac-card ac-pad"><h2>Maiores atrasos</h2>
            @forelse($maisAtrasadas as $cobranca)
                <x-ui.list-item>
                    <div><strong>{{ $cobranca->matricula?->aluno_nome ?? 'Aluno #'.$cobranca->matricula?->uwata_user_id }}</strong><div>{{ Dinheiro::formatar($cobranca->valor_centavos) }} · venceu {{ $cobranca->vencimento->format('d/m/Y') }}</div></div>
                    <x-slot:actions><x-ui.badge tone="danger">Em atraso</x-ui.badge></x-slot:actions>
                </x-ui.list-item>
            @empty
                <x-ui.empty title="Ninguém em atraso" boxed>Nenhuma cobrança pendente com vencimento passado.</x-ui.empty>
            @endforelse
            </section>
            </div>
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
