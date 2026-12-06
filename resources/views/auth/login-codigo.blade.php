<x-layouts.auth :title="'Código do autenticador'">
    <div class="ac-auth__cartao">
        <header class="ac-auth__cabeca">
            <h1>Código do autenticador</h1>
            <p>Digite os 6 números que o aplicativo autenticador mostra agora.</p>
        </header>
        @if(session('error'))<x-ui.notice variant="error" live>{{ session('error') }}</x-ui.notice>@endif
        <x-ui.form-errors :errors="$errors" />
        @if($codigoLocal)<x-ui.notice variant="info">Ambiente local: o código agora é <strong>{{ $codigoLocal }}</strong>. Isso não aparece em produção.</x-ui.notice>@endif
        <form method="post" action="{{ route('login.codigo.store') }}" class="uwata-stack-form">
            @csrf
            <label for="codigo">Código
                <input id="codigo" name="codigo" type="text" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" required autofocus autocomplete="one-time-code" @error('codigo') aria-invalid="true" @enderror>
            </label>
            <x-ui.button type="submit" action="login" size="lg" class="ac-auth__entrar">Confirmar</x-ui.button>
        </form>
        <p class="ac-auth__voltar"><a class="ac-link" href="{{ route('login') }}">Voltar</a></p>
    </div>
</x-layouts.auth>
