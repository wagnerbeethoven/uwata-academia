<x-layouts.auth :title="'Equipe'">
    <div class="ac-auth__cartao">
        <header class="ac-auth__cabeca">
            <h1>Entrada da equipe</h1>
            <p>Só para quem administra as academias no {{ config('app.name') }}. Use o e-mail, a senha e o código do aplicativo autenticador.</p>
        </header>
        <x-ui.form-errors :errors="$errors" />
        <form method="post" action="{{ route('admin.entrar.store') }}" class="uwata-stack-form">
            @csrf
            <label for="email">E-mail
                <input id="email" name="email" type="email" maxlength="255" required autocomplete="username" autofocus value="{{ old('email') }}" @error('email') aria-invalid="true" @enderror>
            </label>
            <label for="password">Senha
                <input id="password" name="password" type="password" maxlength="255" required autocomplete="current-password">
            </label>
            <label for="codigo">Código do autenticador
                <input id="codigo" name="codigo" type="text" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" required autocomplete="one-time-code">
            </label>
            <x-ui.button type="submit" action="login" size="lg" class="ac-auth__entrar">Entrar</x-ui.button>
        </form>
        <p class="ac-auth__voltar"><a class="ac-link" href="{{ route('login') }}">Sou da academia ou aluno</a></p>
    </div>
</x-layouts.auth>
