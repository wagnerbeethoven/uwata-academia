@props(['title' => null])
@php
    $academia = request()->route('academia');
    $academia = $academia instanceof \App\Models\Academia ? $academia : null;
    $grupos = [
        'Dia a dia' => ['painel' => 'Painel', 'alunos' => 'Alunos', 'matriculas' => 'Matrículas', 'presencas' => 'Frequência'],
        'Financeiro' => ['cobrancas' => 'Cobranças', 'planos' => 'Planos', 'relatorios' => 'Relatórios', 'retencao' => 'Retenção'],
        'Gestão' => ['professores' => 'Professores', 'servicos' => 'Serviços', 'filiais' => 'Filiais', 'equipe' => 'Equipe'],
    ];
    $atual = $academia ? (string) str(request()->route()->getName())->after('academia.')->before('.') : null;
    $podeConfigurar = $academia && auth()->user()?->can('configurar', $academia);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
        @fluxAppearance(['nonce' => Vite::cspNonce()])
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="uwata-system min-h-screen">
        <a href="#main-content" class="uwata-skip-link">Ir para o conteúdo</a>
        @if($academia)
            <div class="ac-shell">
                <aside class="ac-side">
                    <details class="ac-side__menu">
                        <summary class="ac-side__bar">
                            <span class="ac-side__brand"><span class="ac-side__logo" aria-hidden="true">{{ mb_substr($academia->nome, 0, 1) }}</span><span>{{ $academia->nome }}</span></span>
                            <span class="ac-side__toggle">Menu</span>
                        </summary>
                        <nav aria-label="Academia" class="ac-nav">
                            @foreach($grupos as $grupo => $itens)
                                <p class="ac-nav__group">{{ $grupo }}</p>
                                @foreach($itens as $chave => $rotulo)
                                    <a class="ac-nav__link" href="{{ route('academia.'.$chave.'.index', $academia) }}" @if($atual === $chave) aria-current="page" @endif>{{ $rotulo }}</a>
                                @endforeach
                            @endforeach
                            @if($podeConfigurar)
                                <p class="ac-nav__group">Conta</p>
                                <a class="ac-nav__link" href="{{ route('academia.configuracoes.edit', $academia) }}" @if($atual === 'configuracoes') aria-current="page" @endif>Configurações</a>
                            @endif
                        </nav>
                    </details>
                </aside>
                <main id="main-content" tabindex="-1" class="ac-main">
                    @if(session('status'))<x-ui.notice variant="success" live>{{ session('status') }}</x-ui.notice>@endif
                    {{ $slot }}
                </main>
            </div>
        @else
            <main id="main-content" tabindex="-1">
                @if(session('status'))<x-ui.notice variant="success" live class="uwata-l-page uwata-l-page--narrow">{{ session('status') }}</x-ui.notice>@endif
                {{ $slot }}
            </main>
        @endif
        @fluxScripts
    </body>
</html>
