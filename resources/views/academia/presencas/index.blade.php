<x-layouts.app :title="'Frequência'">
    <x-layout.page width="medium">
        <x-layout.stack>
            @include('academia._nav', ['academia' => $academia, 'atual' => 'presencas'])
            <h1>Frequência</h1>
            <x-ui.form-errors :errors="$errors" />

            <form method="post" action="{{ route('academia.presencas.store', $academia) }}" class="uwata-stack-form">
                @csrf
                <label for="matricula_id">Aluno
                    <select id="matricula_id" name="matricula_id" required>
                        <option value="">Escolha o aluno</option>
                        @foreach($matriculas as $matricula)
                            <option value="{{ $matricula->id }}" @selected((int) old('matricula_id') === $matricula->id)>{{ $matricula->aluno_nome ?? 'Aluno #'.$matricula->uwata_user_id }}</option>
                        @endforeach
                    </select>
                    @error('matricula_id')<p class="uwata-field-error">{{ $message }}</p>@enderror
                </label>
                <label for="filial_id">Filial
                    <select id="filial_id" name="filial_id" required>
                        @foreach($filiais->where('ativa', true) as $filial)
                            <option value="{{ $filial->id }}" @selected((int) old('filial_id', $filialId) === $filial->id)>{{ $filial->nome }}</option>
                        @endforeach
                    </select>
                    @error('filial_id')<p class="uwata-field-error">{{ $message }}</p>@enderror
                </label>
                <x-layout.actions>
                    <x-ui.button type="submit" action="save">Registrar entrada</x-ui.button>
                </x-layout.actions>
            </form>

            <h2>Entradas de {{ $dia->format('d/m/Y') }}</h2>
            <form method="get" action="{{ route('academia.presencas.index', $academia) }}" class="uwata-stack-form">
                <label for="dia">Dia
                    <input id="dia" name="dia" type="date" value="{{ $dia->toDateString() }}">
                </label>
                <label for="filtro_filial">Filial
                    <select id="filtro_filial" name="filial">
                        <option value="">Todas</option>
                        @foreach($filiais as $filial)
                            <option value="{{ $filial->id }}" @selected($filialId === $filial->id)>{{ $filial->nome }}</option>
                        @endforeach
                    </select>
                </label>
                <x-layout.actions>
                    <x-ui.button type="submit" variant="secondary" :icon="false">Filtrar</x-ui.button>
                </x-layout.actions>
            </form>

            @forelse($presencas as $presenca)
                <x-ui.list-item>
                    <div>
                        <strong>{{ $presenca->matricula?->aluno_nome ?? 'Aluno #'.$presenca->uwata_user_id }}</strong>
                        <div>{{ $presenca->filial?->nome }}</div>
                    </div>
                    <x-slot:actions>{{ $presenca->entrada_em->format('H:i') }}</x-slot:actions>
                </x-ui.list-item>
            @empty
                <x-ui.empty title="Nenhuma entrada nesse dia" boxed>Registre a entrada de um aluno no formulário acima.</x-ui.empty>
            @endforelse
            {{ $presencas->links() }}
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
