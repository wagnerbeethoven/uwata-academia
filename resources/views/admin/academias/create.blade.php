<x-layouts.app :title="'Nova academia'">
    <x-layout.page width="narrow">
        <x-layout.stack>
            <x-ui.button variant="link" :href="route('admin.academias.index')" action="back">Academias</x-ui.button>
            <h1>Nova academia</h1>
            <x-ui.form-errors :errors="$errors" />
            <form method="post" action="{{ route('admin.academias.store') }}" class="uwata-stack-form">
                @csrf
                @include('admin.academias._campos')
                <label for="email_dono">E-mail do dono (recebe o convite para criar a senha)
                    <input id="email_dono" name="email_dono" type="email" maxlength="255" required value="{{ old('email_dono') }}" @error('email_dono') aria-invalid="true" @enderror>
                    @error('email_dono')<p class="uwata-field-error">{{ $message }}</p>@enderror
                </label>
                <x-layout.actions>
                    <x-ui.button type="submit" action="save">Cadastrar academia</x-ui.button>
                </x-layout.actions>
            </form>
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
