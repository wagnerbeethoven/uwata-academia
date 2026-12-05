@php use App\Support\Dinheiro; @endphp
<x-layouts.app :title="'Retenção'">
    <x-layout.page width="medium">
        <x-layout.stack>
            @include('academia._nav', ['academia' => $academia, 'atual' => 'retencao'])
            <h1>Retenção</h1>
            <x-ui.stats variant="boxed">
                <x-ui.stat label="Receita mensal recorrente" :value="Dinheiro::formatar($receita)" />
                <x-ui.stat label="Alunos em risco" :value="count($emRisco)" :alert="$emRisco !== []" />
            </x-ui.stats>

            <h2>Alunos em risco de sair</h2>
            <p>Matrículas ativas sem entrada há {{ $diasSemVir }} dias ou mais. Um contato rápido costuma segurar o aluno.</p>
            @forelse($emRisco as $linha)
                <x-ui.list-item>
                    <div>
                        <strong>{{ $linha['matricula']->aluno_nome ?? 'Aluno #'.$linha['matricula']->uwata_user_id }}</strong>
                        <div>{{ $linha['nunca_veio'] ? 'Ainda não veio desde a matrícula, há '.$linha['dias'].' dias' : 'Sem vir há '.$linha['dias'].' dias' }}</div>
                    </div>
                    <x-slot:actions>
                        <x-ui.button variant="text" size="sm" :icon="false" :href="route('academia.alunos.show', [$academia, $linha['matricula']->uwata_user_id])">Ver aluno</x-ui.button>
                    </x-slot:actions>
                </x-ui.list-item>
            @empty
                <x-ui.empty title="Ninguém em risco" boxed>Todos os alunos ativos vieram nos últimos {{ $diasSemVir }} dias.</x-ui.empty>
            @endforelse

            <h2>Quantos ficam, por mês de início</h2>
            <x-ui.detail-list>
                @foreach($coortes as $linha)
                    <x-ui.detail :label="$linha['mes']">{{ $linha['iniciadas'] === 0 ? 'Sem matrículas' : $linha['ativas'].' de '.$linha['iniciadas'].' ativas ('.$linha['percentual'].'%)' }}</x-ui.detail>
                @endforeach
            </x-ui.detail-list>

            <h2>Quando o espaço enche, últimos 30 dias</h2>
            <x-ui.detail-list>
                @foreach($picos as $dia => $periodos)
                    <x-ui.detail :label="$dia">Manhã {{ $periodos['manha'] }} · Tarde {{ $periodos['tarde'] }} · Noite {{ $periodos['noite'] }}</x-ui.detail>
                @endforeach
            </x-ui.detail-list>
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
