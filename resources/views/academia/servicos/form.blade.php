<x-layouts.app :title="$servico ? 'Editar serviço' : 'Novo serviço'">
    <x-layout.page width="narrow">
        <x-layout.stack>
            <header class="ac-head" data-page-heading><div><h1>{{ $servico ? 'Editar serviço' : 'Novo serviço' }}</h1></div></header>
            <x-ui.form-errors :errors="$errors" />
            <div class="ac-card ac-pad">
<form method="post" action="{{ $servico ? route('academia.servicos.update', [$academia, $servico]) : route('academia.servicos.store', $academia) }}" class="uwata-stack-form">
                @csrf
                @if($servico) @method('PUT') @endif
                <label for="nome">Nome
                    <input id="nome" name="nome" type="text" maxlength="120" required value="{{ old('nome', $servico?->nome) }}" @error('nome') aria-invalid="true" @enderror>
                    @error('nome')<p class="uwata-field-error">{{ $message }}</p>@enderror
                </label>
                <x-layout.actions>
                    <x-ui.button type="submit" action="save">Salvar</x-ui.button>
                </x-layout.actions>
            </form>
</div>
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
