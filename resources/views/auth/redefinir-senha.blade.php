<x-layouts.auth :title="'Nova senha'">
    <div class="ac-auth__cartao">
        <header class="ac-auth__cabeca">
            <h1>Nova senha</h1>
            <p>Escolha uma senha com pelo menos 12 caracteres.</p>
        </header>
        <x-ui.form-errors :errors="$errors" />
        <form method="post" action="{{ route('senha.salvar') }}" class="uwata-stack-form">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label for="email">E-mail
                <input id="email" name="email" type="email" maxlength="255" required autocomplete="username" value="{{ old('email', $email) }}" @error('email') aria-invalid="true" @enderror>
            </label>
            <label for="password">Nova senha
                <input id="password" name="password" type="password" minlength="12" maxlength="255" required autocomplete="new-password" autofocus @error('password') aria-invalid="true" @enderror>
            </label>
            <label for="password_confirmation">Repita a senha
                <input id="password_confirmation" name="password_confirmation" type="password" minlength="12" maxlength="255" required autocomplete="new-password">
            </label>
            <x-ui.button type="submit" action="save" size="lg" class="ac-auth__entrar">Salvar a senha</x-ui.button>
        </form>
    </div>
</x-layouts.auth>
