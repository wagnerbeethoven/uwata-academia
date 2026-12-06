<x-layouts.app :title="'Configurações'">
    <x-layout.page width="medium">
        <x-layout.stack>
            <header class="ac-head" data-page-heading><div><h1>Configurações</h1><p class="ac-head__sub">Dados da academia.</p></div></header>
            <x-ui.form-errors :errors="$errors" />
            <section class="ac-card ac-pad">
<form method="post" action="{{ route('academia.configuracoes.update', $academia) }}" class="uwata-stack-form">
                @csrf @method('PUT')
                <label for="nome">Nome
                    <input id="nome" name="nome" type="text" maxlength="120" required value="{{ old('nome', $academia->nome) }}" @error('nome') aria-invalid="true" @enderror>
                    @error('nome')<p class="uwata-field-error">{{ $message }}</p>@enderror
                </label>
                <label for="documento">CNPJ (opcional)
                    <input id="documento" name="documento" type="text" maxlength="18" value="{{ old('documento', $academia->documento) }}" @error('documento') aria-invalid="true" @enderror>
                    @error('documento')<p class="uwata-field-error">{{ $message }}</p>@enderror
                </label>
                <label for="cor_primaria">Cor principal (opcional, #RRGGBB)
                    <input id="cor_primaria" name="cor_primaria" type="text" maxlength="7" value="{{ old('cor_primaria', $academia->cor_primaria) }}" @error('cor_primaria') aria-invalid="true" @enderror>
                    @error('cor_primaria')<p class="uwata-field-error">{{ $message }}</p>@enderror
                </label>
                <x-layout.actions><x-ui.button type="submit" action="save">Salvar</x-ui.button></x-layout.actions>
            </form>
</section>
            <section class="ac-card ac-pad">
                <h2>Contrato de matrícula</h2>
                <p>O texto que o aluno assina ao se matricular, com as suas regras de pagamento e cancelamento.</p>
                <x-layout.actions align="start"><x-ui.button variant="secondary" :icon="false" :href="route('academia.contrato-modelo.edit', $academia)">Editar o modelo</x-ui.button></x-layout.actions>
            </section>
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
