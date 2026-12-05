@php use App\Support\Dinheiro; @endphp
<x-layouts.app :title="'Relatórios'">
    <x-layout.page width="medium">
        <x-layout.stack>
            @include('academia._nav', ['academia' => $academia, 'atual' => 'relatorios'])
            <h1>Relatórios</h1>
            <x-ui.stats variant="boxed">
                <x-ui.stat label="A receber" :value="Dinheiro::formatar($pendente)" />
                <x-ui.stat label="Em atraso" :value="Dinheiro::formatar($emAtraso)" :alert="$emAtraso > 0" />
            </x-ui.stats>

            <h2>Previsão de caixa</h2>
            <p>Cobranças já geradas que vencem até a data, mais uma estimativa das renovações (preço das matrículas que acabam no período vezes a taxa de permanência observada). É estimativa, não promessa.</p>
            <x-ui.detail-list>
                @foreach($previsao as $linha)
                    <x-ui.detail :label="'Próximos '.$linha['dias'].' dias'">{{ Dinheiro::formatar($linha['pendentes']) }} em cobranças · {{ $linha['renovacoes'] !== null ? 'cerca de '.Dinheiro::formatar($linha['renovacoes']).' em renovações' : 'renovações sem histórico para estimar' }}</x-ui.detail>
                @endforeach
            </x-ui.detail-list>

            <h2>Recebido por mês</h2>
            <x-ui.detail-list>
                @foreach($receita as $mes => $valor)
                    <x-ui.detail :label="$mes">{{ Dinheiro::formatar($valor) }}</x-ui.detail>
                @endforeach
            </x-ui.detail-list>

            <h2>Matrículas por situação</h2>
            @if($porStatus->isEmpty())
                <x-ui.empty title="Sem matrículas" boxed>Os números aparecem depois da primeira matrícula.</x-ui.empty>
            @else
                <x-ui.detail-list>
                    @foreach($porStatus as $status => $total)
                        <x-ui.detail :label="$statusRotulos[$status] ?? $status">{{ $total }}</x-ui.detail>
                    @endforeach
                </x-ui.detail-list>
            @endif

            <h2>Alunos ativos por plano</h2>
            @if($porPlano->isEmpty())
                <x-ui.empty title="Sem matrículas ativas" boxed>Nenhum plano com aluno ativo.</x-ui.empty>
            @else
                <x-ui.detail-list>
                    @foreach($porPlano as $planoId => $total)
                        <x-ui.detail :label="$planos[$planoId] ?? 'Plano removido'">{{ $total }}</x-ui.detail>
                    @endforeach
                </x-ui.detail-list>
            @endif

            <h2>Entradas por filial, últimos 30 dias</h2>
            @if($porFilial->isEmpty())
                <x-ui.empty title="Sem entradas" boxed>Nenhuma entrada registrada nos últimos 30 dias.</x-ui.empty>
            @else
                <x-ui.detail-list>
                    @foreach($porFilial as $filialId => $total)
                        <x-ui.detail :label="$filiais[$filialId] ?? 'Filial removida'">{{ $total }}</x-ui.detail>
                    @endforeach
                </x-ui.detail-list>
            @endif
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
