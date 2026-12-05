@php use App\Enums\CobrancaStatus; use App\Enums\FormaPagamento; use App\Support\Dinheiro; @endphp
<x-layouts.app :title="'Cobranças'">
    <x-layout.page width="medium">
        <x-layout.stack>
            @include('academia._nav', ['academia' => $academia, 'atual' => 'cobrancas'])
            <h1>Cobranças</h1>
            <x-ui.form-errors :errors="$errors" />
            @if($emAtraso > 0)
                <x-ui.notice variant="warning">{{ $emAtraso }} {{ $emAtraso === 1 ? 'cobrança em atraso' : 'cobranças em atraso' }}.</x-ui.notice>
            @endif

            <x-layout.actions align="start">
                @foreach($filtros as $chave => $rotulo)
                    <x-ui.button :variant="$filtro === $chave ? 'secondary' : 'text'" size="sm" :icon="false" :href="route('academia.cobrancas.index', [$academia, 'situacao' => $chave])" :aria-current="$filtro === $chave ? 'page' : null">{{ $rotulo }}</x-ui.button>
                @endforeach
            </x-layout.actions>

            @forelse($cobrancas as $cobranca)
                @php
                    $atraso = $cobranca->emAtraso();
                    $tom = $atraso ? 'danger' : match ($cobranca->status) {
                        CobrancaStatus::Paga => 'success',
                        CobrancaStatus::Pendente => 'warning',
                        default => 'muted',
                    };
                @endphp
                <x-ui.list-item>
                    <div>
                        <strong>{{ $cobranca->matricula?->aluno_nome ?? 'Aluno #'.$cobranca->matricula?->uwata_user_id }}</strong>
                        <div>{{ Dinheiro::formatar($cobranca->valor_centavos) }} · vence {{ $cobranca->vencimento->format('d/m/Y') }}</div>
                        @if($cobranca->pago_em)<div>Paga em {{ $cobranca->pago_em->format('d/m/Y') }} · {{ $cobranca->forma_pagamento?->rotulo() }}</div>@endif
                    </div>
                    <x-slot:actions>
                        <x-ui.badge :tone="$tom">{{ $atraso ? 'Em atraso' : $cobranca->status->rotulo() }}</x-ui.badge>
                        @if($cobranca->status === CobrancaStatus::Pendente)
                            <form method="post" action="{{ route('academia.cobrancas.pagar', [$academia, $cobranca]) }}">
                                @csrf
                                <label for="forma-{{ $cobranca->id }}" class="sr-only">Forma de pagamento</label>
                                <select id="forma-{{ $cobranca->id }}" name="forma" required>
                                    @foreach(FormaPagamento::cases() as $forma)
                                        <option value="{{ $forma->value }}">{{ $forma->rotulo() }}</option>
                                    @endforeach
                                </select>
                                <x-ui.button type="submit" variant="secondary" size="sm" :icon="false">Registrar pagamento</x-ui.button>
                            </form>
                            <form method="post" action="{{ route('academia.cobrancas.cancelar', [$academia, $cobranca]) }}">@csrf<x-ui.button type="submit" variant="danger" size="sm" action="cancel">Cancelar</x-ui.button></form>
                        @endif
                    </x-slot:actions>
                </x-ui.list-item>
            @empty
                <x-ui.empty title="Nenhuma cobrança nesta lista" boxed>As cobranças nascem com a matrícula e a cada renovação.</x-ui.empty>
            @endforelse
            {{ $cobrancas->links() }}
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
