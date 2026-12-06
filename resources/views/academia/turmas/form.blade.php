@php use App\Enums\DiaDaSemana; @endphp
<x-layouts.app :title="$turma ? 'Editar turma' : 'Nova turma'">
    <x-layout.page width="narrow">
        <x-layout.stack>
            <header class="ac-head" data-page-heading><div><h1>{{ $turma ? 'Editar turma' : 'Nova turma' }}</h1></div></header>
            <x-ui.form-errors :errors="$errors" />
            <div class="ac-card ac-pad">
                <form method="post" action="{{ $turma ? route('academia.turmas.update', [$academia, $turma]) : route('academia.turmas.store', $academia) }}" class="uwata-stack-form">
                    @csrf
                    @if($turma) @method('PUT') @endif
                    <label for="nome">Nome
                        <input id="nome" name="nome" type="text" maxlength="120" required value="{{ old('nome', $turma?->nome) }}" @error('nome') aria-invalid="true" @enderror>
                    </label>
                    <label for="filial_id">Filial
                        <select id="filial_id" name="filial_id" required>
                            @foreach($filiais as $filial)
                                <option value="{{ $filial->id }}" @selected((int) old('filial_id', $turma?->filial_id) === $filial->id)>{{ $filial->nome }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label for="dia_semana">Dia da semana
                        <select id="dia_semana" name="dia_semana" required>
                            @foreach(DiaDaSemana::cases() as $dia)
                                <option value="{{ $dia->value }}" @selected((string) old('dia_semana', $turma?->dia_semana?->value ?? 1) === (string) $dia->value)>{{ $dia->rotulo() }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label for="inicio">Início
                        <input id="inicio" name="inicio" type="time" required value="{{ old('inicio', $turma?->inicio) }}" @error('inicio') aria-invalid="true" @enderror>
                    </label>
                    <label for="fim">Fim
                        <input id="fim" name="fim" type="time" required value="{{ old('fim', $turma?->fim) }}" @error('fim') aria-invalid="true" @enderror>
                    </label>
                    <label for="capacidade">Vagas
                        <input id="capacidade" name="capacidade" type="number" min="1" max="500" required value="{{ old('capacidade', $turma?->capacidade ?? 20) }}" @error('capacidade') aria-invalid="true" @enderror>
                    </label>
                    <x-layout.actions><x-ui.button type="submit" action="save">Salvar</x-ui.button></x-layout.actions>
                </form>
            </div>
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
