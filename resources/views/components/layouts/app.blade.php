@props(['title' => null])
@php
    $academia = request()->route('academia');
    $academia = $academia instanceof \App\Models\Academia ? $academia : null;
    $grupos = [
        'Dia a dia' => ['painel' => 'Painel', 'alunos' => 'Alunos', 'interessados' => 'Interessados', 'matriculas' => 'Matrículas', 'turmas' => 'Turmas', 'presencas' => 'Frequência'],
        'Financeiro' => ['cobrancas' => 'Cobranças', 'caixa' => 'Caixa', 'planos' => 'Planos', 'relatorios' => 'Relatórios', 'retencao' => 'Retenção'],
        'Gestão' => ['professores' => 'Professores', 'servicos' => 'Serviços', 'filiais' => 'Filiais', 'equipe' => 'Equipe', 'atividade' => 'Atividade'],
    ];
    $atual = $academia ? (string) str(request()->route()->getName())->after('academia.')->before('.') : null;
    $podeConfigurar = $academia && auth()->user()?->can('configurar', $academia);
    // A recepção só opera o dia a dia: sem painel financeiro, planos, equipe nem relatórios.
    if ($academia && ! auth()->user()?->can('gerir', $academia)) {
        $grupos = ['Recepção' => ['presencas' => 'Frequência', 'matriculas' => 'Matrículas', 'interessados' => 'Interessados', 'turmas' => 'Turmas', 'alunos' => 'Alunos', 'cobrancas' => 'Cobranças']];
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.favicon')
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
        @fluxAppearance(['nonce' => Vite::cspNonce()])
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="uwata-system min-h-screen">
        <a href="#main-content" class="uwata-skip-link">Ir para o conteúdo</a>
        @if($academia)
            @php
                $icones = ['painel' => 'home', 'alunos' => 'users', 'interessados' => 'interessados', 'turmas' => 'turmas', 'matriculas' => 'matriculas', 'presencas' => 'presencas', 'cobrancas' => 'cobrancas', 'caixa' => 'caixa', 'planos' => 'planos', 'relatorios' => 'relatorios', 'retencao' => 'retencao', 'professores' => 'professores', 'servicos' => 'servicos', 'filiais' => 'filiais', 'equipe' => 'equipe', 'atividade' => 'atividade'];
                $usuario = auth()->user();
                $iniciais = collect(explode(' ', (string) $usuario?->name))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
            @endphp
            <x-ui.nav-sprite />
            <flux:sidebar sticky collapsible class="uwata-system-sidebar">
                <flux:sidebar.header>
                    <a href="{{ route('academia.painel.index', $academia) }}" aria-label="{{ config('app.name') }}, início" class="uwata-logo uwata-logo-sm uwata-sidebar-logo h-10 min-w-0 px-2 in-data-flux-sidebar-collapsed-desktop:w-10 in-data-flux-sidebar-collapsed-desktop:px-0 in-data-flux-sidebar-collapsed-desktop:justify-center in-data-flux-sidebar-collapsed-desktop:in-data-flux-sidebar-active:absolute in-data-flux-sidebar-collapsed-desktop:in-data-flux-sidebar-active:opacity-0"><x-app-logo-icon class="uwata-logo-mark" /></a>
                    <flux:sidebar.collapse class="hidden lg:block" tooltip="Alternar barra lateral" />
                </flux:sidebar.header>
                <div class="uwata-context-switcher in-data-flux-sidebar-collapsed-desktop:hidden">
                    <strong class="ac-gym">{{ $academia->nome }}</strong>
                </div>
                <flux:sidebar.nav>
                    <div class="uwata-system-nav flex flex-col">
                        @foreach($grupos as $grupo => $itens)
                            <p class="uwata-nav-label in-data-flux-sidebar-collapsed-desktop:hidden">{{ $grupo }}</p>
                            @foreach($itens as $chave => $rotulo)
                                <x-ui.sidebar-item :icon="$icones[$chave]" :href="route('academia.'.$chave.'.index', $academia)" :current="$atual === $chave">{{ $rotulo }}</x-ui.sidebar-item>
                            @endforeach
                        @endforeach
                        @if($podeConfigurar)
                            <p class="uwata-nav-label in-data-flux-sidebar-collapsed-desktop:hidden">Conta</p>
                            <x-ui.sidebar-item icon="settings" :href="route('academia.configuracoes.edit', $academia)" :current="$atual === 'configuracoes'">Configurações</x-ui.sidebar-item>
                        @endif
                    </div>
                </flux:sidebar.nav>
                <flux:spacer />
                <flux:dropdown position="bottom" align="start" class="hidden lg:block">
                    <flux:sidebar.profile :name="$usuario?->name" :initials="$iniciais" data-test="sidebar-menu-button" />
                    <flux:menu>
                        <div class="px-2 py-1.5 text-start text-sm leading-tight">
                            <flux:heading class="truncate">{{ $usuario?->name }}</flux:heading>
                            <flux:text class="truncate">{{ $usuario?->email }}</flux:text>
                        </div>
                        <flux:menu.separator />
                        <flux:menu.item :href="route('conta.seguranca')">Autenticador</flux:menu.item>
                        <form method="POST" action="{{ route('logout') }}" class="w-full">
                            @csrf
                            <flux:menu.item as="button" type="submit" class="w-full cursor-pointer" data-test="logout-button">Sair</flux:menu.item>
                        </form>
                    </flux:menu>
                </flux:dropdown>
            </flux:sidebar>

            <header class="uwata-mobile-header">
                <a href="{{ route('academia.painel.index', $academia) }}" aria-label="{{ config('app.name') }}, início" class="uwata-logo uwata-logo-sm uwata-mobile-logo"><x-app-logo-icon class="uwata-logo-mark" /><span class="uwata-logo-word">{{ $academia->nome }}</span></a>
                <details class="ac-mobile-menu">
                    <summary>Menu</summary>
                    <nav aria-label="Academia" class="ac-mobile-menu__panel">
                        <strong class="ac-gym">{{ $academia->nome }}</strong>
                        @foreach($grupos as $grupo => $itens)
                            <p class="uwata-nav-label">{{ $grupo }}</p>
                            @foreach($itens as $chave => $rotulo)
                                <x-ui.sidebar-item :icon="$icones[$chave]" :href="route('academia.'.$chave.'.index', $academia)" :current="$atual === $chave">{{ $rotulo }}</x-ui.sidebar-item>
                            @endforeach
                        @endforeach
                        @if($podeConfigurar)
                            <p class="uwata-nav-label">Conta</p>
                            <x-ui.sidebar-item icon="settings" :href="route('academia.configuracoes.edit', $academia)" :current="$atual === 'configuracoes'">Configurações</x-ui.sidebar-item>
                        @endif
                        <x-ui.sidebar-item icon="settings" :href="route('conta.seguranca')">Autenticador</x-ui.sidebar-item>
                        <form method="POST" action="{{ route('logout') }}" class="ac-mobile-menu__logout">@csrf<x-ui.button variant="secondary" size="sm" type="submit" :icon="false">Sair</x-ui.button></form>
                    </nav>
                </details>
            </header>

            <flux:main role="main" class="uwata-system-main ac-main" id="main-content" tabindex="-1">
                @if(session('status'))<x-ui.notice variant="success" live>{{ session('status') }}</x-ui.notice>@endif
                @if(session('error'))<x-ui.notice variant="error" live>{{ session('error') }}</x-ui.notice>@endif
                {{ $slot }}
            </flux:main>
        @else
            <main id="main-content" tabindex="-1">
                @if(session('status'))<x-ui.notice variant="success" live class="uwata-l-page uwata-l-page--narrow">{{ session('status') }}</x-ui.notice>@endif
                @if(session('error'))<x-ui.notice variant="error" live class="uwata-l-page uwata-l-page--narrow">{{ session('error') }}</x-ui.notice>@endif
                {{ $slot }}
            </main>
        @endif
        @fluxScripts
    </body>
</html>
