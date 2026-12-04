<x-layouts.app :title="'Adicionar professor'">
    <x-layout.page width="narrow">
        <x-layout.stack>
            @include('academia._nav', ['academia' => $academia, 'atual' => 'professores'])
            <h1>Adicionar professor</h1>
            <x-ui.form-errors :errors="$errors" />
            <form method="post" action="{{ route('academia.professores.store', $academia) }}" class="uwata-stack-form">
                @csrf
                <label for="email_professor">E-mail do professor no {{ config('app.name') }}
                    <input id="email_professor" name="email_professor" type="email" maxlength="255" required value="{{ old('email_professor') }}" @error('email_professor') aria-invalid="true" @enderror>
                    @error('email_professor')<p class="uwata-field-error">{{ $message }}</p>@enderror
                </label>
                <x-layout.actions>
                    <x-ui.button type="submit" action="save">Adicionar</x-ui.button>
                </x-layout.actions>
            </form>
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
