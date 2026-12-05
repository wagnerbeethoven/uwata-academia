@php use App\Enums\CobrancaStatus; use App\Enums\MatriculaStatus; use App\Support\Dinheiro; @endphp
<x-layouts.app :title="$matricula->aluno_nome ?? 'Matrícula'">
    <x-layout.page width="medium">
        <x-layout.stack>
            @include('academia._nav', ['academia' => $academia, 'atual' => 'matriculas'])
            <h1>{{ $matricula->aluno_nome ?? 'Aluno #'.$matricula->uwata_user_id }}</h1>
            <x-ui.detail-list>
                <x-ui.detail label="Situação">{{ $matricula->status->rotulo() }}</x-ui.detail>
                <x-ui.detail label="Plano">{{ $matricula->plano?->nome }}</x-ui.detail>
                <x-ui.detail label="Filial">{{ $matricula->filial?->nome }}</x-ui.detail>
                <x-ui.detail label="Preço combinado">{{ Dinheiro::formatar($matricula->preco_centavos) }}</x-ui.detail>
                <x-ui.detail label="Início">{{ $matricula->inicio->format('d/m/Y') }}</x-ui.detail>
                <x-ui.detail label="Fim">{{ $matricula->fim?->format('d/m/Y') ?? 'Sem data final' }}</x-ui.detail>
            </x-ui.detail-list>

            <x-layout.actions align="start">
                @if($matricula->status === MatriculaStatus::Ativa && $matricula->fim)
                    <form method="post" action="{{ route('academia.matriculas.renovar', [$academia, $matricula]) }}">@csrf<x-ui.button type="submit" variant="secondary" :icon="false">Renovar</x-ui.button></form>
                @endif
                <x-ui.button variant="text" :icon="false" :href="route('academia.alunos.show', [$academia, $matricula->uwata_user_id])">Ver aluno</x-ui.button>
                <x-ui.button variant="text" :icon="false" :href="route('academia.matriculas.index', $academia)">Voltar às matrículas</x-ui.button>
            </x-layout.actions>

            <h2>Cobranças</h2>
            @forelse($cobrancas as $cobranca)
                <x-ui.list-item>
                    <div>
                        <strong>{{ Dinheiro::formatar($cobranca->valor_centavos) }}</strong>
                        <div>Vence {{ $cobranca->vencimento->format('d/m/Y') }}@if($cobranca->pago_em) · paga em {{ $cobranca->pago_em->format('d/m/Y') }} ({{ $cobranca->forma_pagamento?->rotulo() }})@endif</div>
                    </div>
                    <x-slot:actions>
                        <x-ui.badge :tone="$cobranca->emAtraso() ? 'danger' : match ($cobranca->status) { CobrancaStatus::Paga => 'success', CobrancaStatus::Pendente => 'warning', default => 'muted' }">{{ $cobranca->emAtraso() ? 'Em atraso' : $cobranca->status->rotulo() }}</x-ui.badge>
                    </x-slot:actions>
                </x-ui.list-item>
            @empty
                <x-ui.empty title="Sem cobranças" boxed>As cobranças nascem com a matrícula e a cada renovação.</x-ui.empty>
            @endforelse

            <h2>Últimas entradas</h2>
            @forelse($presencas as $presenca)
                <x-ui.list-item>
                    <div><strong>{{ $presenca->entrada_em->format('d/m/Y H:i') }}</strong><div>{{ $presenca->filial?->nome }}</div></div>
                </x-ui.list-item>
            @empty
                <x-ui.empty title="Nenhuma entrada registrada" boxed>As entradas registradas na recepção aparecem aqui.</x-ui.empty>
            @endforelse
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
