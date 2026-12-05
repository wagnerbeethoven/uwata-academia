<x-layouts.auth :title="'Entrar'">
    <div class="ac-auth__cartao">
        <header class="ac-auth__cabeca">
            <h1>Entrar</h1>
            <p>Use a sua conta do Uwata. Você não cria outra senha.</p>
        </header>
        @if(session('error'))<x-ui.notice variant="error" live>{{ session('error') }}</x-ui.notice>@endif
        <x-ui.button :href="route('login.uwata')" action="login" size="lg" class="ac-auth__entrar">Entrar com Uwata</x-ui.button>
        <p class="ac-auth__nota">Ainda não tem conta no Uwata? Ela é criada no próprio Uwata, quando a academia matricula você.</p>
        <p class="ac-auth__voltar"><a class="ac-link" href="{{ route('home') }}">Voltar ao início</a> · <a class="ac-link" href="{{ route('admin.entrar') }}">Sou da equipe do Uwata</a></p>
    </div>
</x-layouts.auth>
