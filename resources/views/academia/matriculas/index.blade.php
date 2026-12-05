@php use App\Enums\MatriculaStatus; use App\Support\Dinheiro; @endphp
<x-layouts.app :title="'Matrículas'">
    <x-layout.page width="medium">
        <x-layout.stack>
            @include('academia._nav', ['academia' => $academia, 'atual' => 'matriculas'])
            <h1>Matrículas</h1>
            <x-layout.actions align="start">
                <x-ui.button :href="route('academia.matriculas.create', $academia)" action="create">Nova matrícula</x-ui.button>
            </x-layout.actions>

            <x-ui.filter-bar :action="route('academia.matriculas.index', $academia)" :clear-url="$filtrado ? route('academia.matriculas.index', $academia) : null" :count="$matriculas->total()" count-singular="matrícula" count-plural="matrículas" :active="$filtrado">
                <label for="q">Aluno
                    <input id="q" name="q" type="search" maxlength="80" value="{{ $busca }}">
                </label>
                <label for="situacao">Situação
                    <select id="situacao" name="situacao">
                        <option value="">Todas</option>
                        @foreach(MatriculaStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected($situacao === $status)>{{ $status->rotulo() }}</option>
                        @endforeach
                    </select>
                </label>
                <label for="atraso" class="uwata-check">
                    <input id="atraso" name="atraso" type="checkbox" value="1" @checked($soAtraso)> Só em atraso
                </label>
            </x-ui.filter-bar>

            @forelse($matriculas as $matricula)
                @php
                    $tom = match ($matricula->status) {
                        MatriculaStatus::Ativa => 'success',
                        MatriculaStatus::Pendente, MatriculaStatus::Suspensa => 'warning',
                        default => 'muted',
                    };
                @endphp
                <x-ui.list-item>
                    <div>
                        <strong>{{ $matricula->aluno_nome ?? 'Aluno #'.$matricula->uwata_user_id }}</strong>
                        <div>{{ $matricula->plano?->nome }} · {{ $matricula->filial?->nome }} · {{ Dinheiro::formatar($matricula->preco_centavos) }}</div>
                        <div>Início {{ $matricula->inicio->format('d/m/Y') }}@if($matricula->fim) · vence {{ $matricula->fim->format('d/m/Y') }}@endif</div>
                    </div>
                    <x-slot:actions>
                        <x-ui.badge :tone="$tom">{{ $matricula->status->rotulo() }}</x-ui.badge>
                        @if($matricula->em_atraso)<x-ui.badge tone="danger">Em atraso</x-ui.badge>@endif
                        <x-ui.button variant="text" size="sm" :icon="false" :href="route('academia.matriculas.show', [$academia, $matricula])">Detalhes</x-ui.button>
                        @if($matricula->status === MatriculaStatus::Ativa && $matricula->fim)
                            <form method="post" action="{{ route('academia.matriculas.renovar', [$academia, $matricula]) }}">@csrf<x-ui.button type="submit" variant="text" size="sm" :icon="false">Renovar</x-ui.button></form>
                        @endif
                        @if($matricula->status->podeIrPara(MatriculaStatus::Suspensa))
                            <form method="post" action="{{ route('academia.matriculas.suspender', [$academia, $matricula]) }}">@csrf<x-ui.button type="submit" variant="text" size="sm" action="pause">Suspender</x-ui.button></form>
                        @endif
                        @if($matricula->status === MatriculaStatus::Suspensa)
                            <form method="post" action="{{ route('academia.matriculas.reativar', [$academia, $matricula]) }}">@csrf<x-ui.button type="submit" variant="text" size="sm" action="enable">Reativar</x-ui.button></form>
                        @endif
                        @if($matricula->status->podeIrPara(MatriculaStatus::Cancelada))
                            <form method="post" action="{{ route('academia.matriculas.cancelar', [$academia, $matricula]) }}">@csrf<x-ui.button type="submit" variant="danger" size="sm" action="cancel">Cancelar</x-ui.button></form>
                        @endif
                    </x-slot:actions>
                </x-ui.list-item>
            @empty
                @if($filtrado)
                    <x-ui.empty title="Nenhuma matrícula com esses filtros" boxed>Tente outro nome ou limpe os filtros.</x-ui.empty>
                @else
                    <x-ui.empty title="Nenhuma matrícula ainda" boxed>Cadastre uma filial e um plano, depois matricule o primeiro aluno.</x-ui.empty>
                @endif
            @endforelse

            {{ $matriculas->links() }}
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
