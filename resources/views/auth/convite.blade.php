<x-layouts.auth :title="'Convite'">
    <div class="ac-auth__cartao">
        <header class="ac-auth__cabeca">
            <h1>Entrar na equipe</h1>
            <p>{{ $convite->academia->nome }} convidou {{ $convite->email }} como {{ $convite->papel->rotulo() }}.</p>
        </header>
        <x-ui.form-errors :errors="$errors" />
        <form method="post" action="{{ route('convite.aceitar', $token) }}" class="uwata-stack-form">
            @csrf
            @if($contaExistente)
                <p>Você já tem senha no {{ config('app.name') }}. Basta aceitar para entrar na equipe e depois entrar com a sua senha.</p>
            @else
                <label for="name">Seu nome
                    <input id="name" name="name" type="text" maxlength="120" required autocomplete="name" autofocus value="{{ old('name') }}" @error('name') aria-invalid="true" @enderror>
                </label>
                <label for="password">Crie uma senha
                    <input id="password" name="password" type="password" minlength="12" maxlength="255" required autocomplete="new-password" aria-describedby="senha-ajuda" @error('password') aria-invalid="true" @enderror>
                    <span id="senha-ajuda" class="ac-auth__nota">Pelo menos 12 caracteres.</span>
                </label>
                <label for="password_confirmation">Repita a senha
                    <input id="password_confirmation" name="password_confirmation" type="password" minlength="12" maxlength="255" required autocomplete="new-password">
                </label>
            @endif
            <x-ui.button type="submit" action="login" size="lg" class="ac-auth__entrar">{{ $contaExistente ? 'Aceitar o convite' : 'Criar senha e entrar' }}</x-ui.button>
        </form>
        <form method="post" action="{{ route('convite.aceitar', $token) }}" class="uwata-stack-form">
            @csrf
            <input type="hidden" name="via" value="uwata">
            <p class="ac-auth__nota">Prefere não criar senha? Entre com a sua conta do Uwata (Google, Apple ou e-mail). Ela precisa usar {{ $convite->email }}.</p>
            <x-ui.button type="submit" variant="secondary" size="lg" class="ac-auth__entrar">Aceitar e entrar com Uwata</x-ui.button>
        </form>
    </div>
</x-layouts.auth>
