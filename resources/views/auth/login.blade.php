<x-layouts.auth :title="'Entrar'">
    <div class="ac-auth__cartao">
        <header class="ac-auth__cabeca">
            <h1>Entrar</h1>
            <p>Para quem trabalha na academia: dono, gestor e recepção.</p>
        </header>
        @if(session('status'))<x-ui.notice variant="success" live>{{ session('status') }}</x-ui.notice>@endif
        @if(session('error'))<x-ui.notice variant="error" live>{{ session('error') }}</x-ui.notice>@endif
        <x-ui.form-errors :errors="$errors" />
        <form method="post" action="{{ route('login.store') }}" class="uwata-stack-form">
            @csrf
            <label for="email">E-mail
                <input id="email" name="email" type="email" maxlength="255" required autocomplete="username" autofocus value="{{ old('email') }}" @error('email') aria-invalid="true" @enderror>
            </label>
            <label for="password">Senha
                <input id="password" name="password" type="password" maxlength="255" required autocomplete="current-password">
            </label>
            <x-ui.button type="submit" action="login" size="lg" class="ac-auth__entrar">Entrar</x-ui.button>
        </form>
        <p class="ac-auth__nota"><a class="ac-link" href="{{ route('senha.pedir') }}">Esqueci a senha</a></p>
        <p class="ac-auth__nota">Ainda não tem acesso? O dono da academia envia um convite por e-mail.</p>
        <p class="ac-auth__voltar"><a class="ac-link" href="{{ route('home') }}">Voltar ao início</a> · <a class="ac-link" href="{{ route('admin.entrar') }}">Sou da equipe do Uwata</a></p>
    </div>
</x-layouts.auth>
