@php use App\Enums\PlanoStatus; use App\Support\Dinheiro; @endphp
<x-layouts.app :title="'Planos'">
    <x-layout.page width="medium">
        <x-layout.stack>
            @include('academia._nav', ['academia' => $academia, 'atual' => 'planos'])
            <h1>Planos</h1>
            <x-layout.actions align="start">
                <x-ui.button :href="route('academia.planos.create', $academia)" action="create">Novo plano</x-ui.button>
            </x-layout.actions>

            @forelse($planos as $plano)
                @php $ativo = $plano->status === PlanoStatus::Ativo; @endphp
                <x-ui.list-item>
                    <div>
                        <strong>{{ $plano->nome }}</strong>
                        <div>{{ Dinheiro::formatar($plano->preco_centavos) }} · {{ $plano->ciclo->rotulo() }}</div>
                        @if($plano->servicos->isNotEmpty())<div>Inclui: {{ $plano->servicos->pluck('nome')->implode(', ') }}</div>@endif
                    </div>
                    <x-slot:actions>
                        <x-ui.badge :tone="$ativo ? 'success' : 'muted'">{{ $ativo ? 'Ativo' : 'Arquivado' }}</x-ui.badge>
                        <x-ui.button variant="secondary" size="sm" :href="route('academia.planos.edit', [$academia, $plano])" action="edit">Editar</x-ui.button>
                        <form method="post" action="{{ route('academia.planos.alternar', [$academia, $plano]) }}">
                            @csrf
                            <x-ui.button type="submit" variant="text" size="sm" :action="$ativo ? 'archive' : 'restore'">{{ $ativo ? 'Arquivar' : 'Reativar' }}</x-ui.button>
                        </form>
                    </x-slot:actions>
                </x-ui.list-item>
            @empty
                <x-ui.empty title="Nenhum plano cadastrado" boxed>Cadastre um plano para poder matricular alunos.</x-ui.empty>
            @endforelse
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
