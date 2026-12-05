<x-layouts.app :title="$filial ? 'Editar filial' : 'Nova filial'">
    <x-layout.page width="narrow">
        <x-layout.stack>
            <header class="ac-head" data-page-heading><div><h1>{{ $filial ? 'Editar filial' : 'Nova filial' }}</h1></div></header>
            <x-ui.form-errors :errors="$errors" />
            <div class="ac-card ac-pad">
<form method="post" action="{{ $filial ? route('academia.filiais.update', [$academia, $filial]) : route('academia.filiais.store', $academia) }}" class="uwata-stack-form">
                @csrf
                @if($filial) @method('PUT') @endif
                <label for="nome">Nome
                    <input id="nome" name="nome" type="text" maxlength="120" required value="{{ old('nome', $filial?->nome) }}" @error('nome') aria-invalid="true" @enderror>
                    @error('nome')<p class="uwata-field-error">{{ $message }}</p>@enderror
                </label>
                <label for="endereco">Endereço (opcional)
                    <input id="endereco" name="endereco" type="text" maxlength="255" value="{{ old('endereco', $filial?->endereco) }}" @error('endereco') aria-invalid="true" @enderror>
                    @error('endereco')<p class="uwata-field-error">{{ $message }}</p>@enderror
                </label>
                <x-layout.actions>
                    <x-ui.button type="submit" action="save">Salvar</x-ui.button>
                </x-layout.actions>
            </form>
</div>
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
