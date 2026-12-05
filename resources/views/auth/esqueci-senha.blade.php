<x-layouts.auth :title="'Esqueci a senha'">
    <div class="ac-auth__cartao">
        <header class="ac-auth__cabeca">
            <h1>Esqueci a senha</h1>
            <p>Informe o e-mail da sua conta. Enviamos um link para criar uma nova senha.</p>
        </header>
        @if(session('status'))<x-ui.notice variant="success" live>{{ session('status') }}</x-ui.notice>@endif
        <x-ui.form-errors :errors="$errors" />
        <form method="post" action="{{ route('senha.enviar') }}" class="uwata-stack-form">
            @csrf
            <label for="email">E-mail
                <input id="email" name="email" type="email" maxlength="255" required autocomplete="username" autofocus value="{{ old('email') }}" @error('email') aria-invalid="true" @enderror>
            </label>
            <x-ui.button type="submit" action="send" size="lg" class="ac-auth__entrar">Enviar o link</x-ui.button>
        </form>
        <p class="ac-auth__voltar"><a class="ac-link" href="{{ route('login') }}">Voltar para entrar</a></p>
    </div>
</x-layouts.auth>
