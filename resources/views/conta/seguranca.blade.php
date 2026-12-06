<x-layouts.auth :title="'Segurança'">
    <div class="ac-auth__cartao">
        <header class="ac-auth__cabeca">
            <h1>Autenticador</h1>
            @if($ativo)
                <p>O autenticador está ativo na sua conta. Se perder o aparelho, peça à equipe do {{ config('app.name') }} para refazer a ativação.</p>
            @elseif($obrigatorio)
                <p>Para dono e gestor o autenticador é obrigatório. Leva um minuto e protege o dinheiro e a equipe da academia.</p>
            @else
                <p>Opcional: com o autenticador, entrar pede também um código do celular.</p>
            @endif
        </header>
        @if(session('error'))<x-ui.notice variant="error" live>{{ session('error') }}</x-ui.notice>@endif
        @if(session('status'))<x-ui.notice variant="success" live>{{ session('status') }}</x-ui.notice>@endif
        <x-ui.form-errors :errors="$errors" />
        @if($ativo)
            @if($volta)<x-ui.button :href="$volta" size="lg" class="ac-auth__entrar">Voltar ao sistema</x-ui.button>@endif
        @else
            <ol class="ac-auth__nota">
                <li>Abra um aplicativo autenticador no celular (Google Authenticator, Microsoft Authenticator, Authy ou 1Password).</li>
                <li>Escaneie o QR code com o aplicativo:
                    <div class="ac-qr" role="img" aria-label="QR code para ativar o autenticador">{!! $qr !!}</div>
                    Sem câmera? Adicione uma conta com esta chave: <strong>{{ $segredo }}</strong>. No celular, <a class="ac-link" href="{{ $uri }}">toque aqui</a> para adicionar direto.</li>
                <li>Digite abaixo o código de 6 números que o aplicativo mostrar.</li>
            </ol>
            <form method="post" action="{{ route('conta.seguranca.store') }}" class="uwata-stack-form">
                @csrf
                <label for="codigo">Código
                    <input id="codigo" name="codigo" type="text" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" required autocomplete="one-time-code" @error('codigo') aria-invalid="true" @enderror>
                </label>
                <x-ui.button type="submit" action="save" size="lg" class="ac-auth__entrar">Ativar</x-ui.button>
            </form>
            @unless($obrigatorio)<p class="ac-auth__voltar"><a class="ac-link" href="{{ $volta ?? route('home') }}">Agora não</a></p>@endunless
        @endif
        <form method="post" action="{{ route('logout') }}" class="ac-auth__voltar">@csrf<button type="submit" class="ac-link">Sair</button></form>
    </div>
</x-layouts.auth>
