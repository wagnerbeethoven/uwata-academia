@php use App\Support\Dinheiro; @endphp
<x-layouts.app :title="$nome">
    <x-layout.page width="medium">
        <x-layout.stack>
            @include('academia._nav', ['academia' => $academia, 'atual' => 'alunos'])
            <h1>{{ $nome }}</h1>
            <x-ui.stats variant="boxed">
                <x-ui.stat label="Já pago" :value="Dinheiro::formatar($pago)" />
                <x-ui.stat label="Em atraso" :value="Dinheiro::formatar($emAtraso)" :alert="$emAtraso > 0" />
                <x-ui.stat label="Entradas" :value="$entradas" />
                <x-ui.stat label="Última entrada" :value="$ultimaEntrada ? \Illuminate\Support\Carbon::parse($ultimaEntrada)->format('d/m/Y') : '—'" />
            </x-ui.stats>
            <h2>Matrículas</h2>
            @foreach($matriculas as $matricula)
                <x-ui.list-item>
                    <div>
                        <strong>{{ $matricula->plano?->nome }}</strong>
                        <div>{{ $matricula->filial?->nome }} · {{ Dinheiro::formatar($matricula->preco_centavos) }} · início {{ $matricula->inicio->format('d/m/Y') }}</div>
                    </div>
                    <x-slot:actions>
                        <x-ui.badge :tone="$matricula->status->value === 'ativa' ? 'success' : 'muted'">{{ $matricula->status->rotulo() }}</x-ui.badge>
                        <x-ui.button variant="text" size="sm" :icon="false" :href="route('academia.matriculas.show', [$academia, $matricula])">Detalhes</x-ui.button>
                    </x-slot:actions>
                </x-ui.list-item>
            @endforeach
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
