@props(['title' => null])
@php
    $persona = \App\Support\PersonaDaLanding::sortear(request()->query('persona'));
    $nome = config('app.name');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.favicon')
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="robots" content="noindex">
        <title>{{ $title ? $title.' · ' : '' }}{{ $nome }}</title>
        <link rel="preload" href="{{ Vite::asset('resources/fonts/instrument-sans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="uwata-system ac-auth">
        <a href="#conteudo" class="uwata-skip-link">Ir para o conteúdo</a>
        <div class="ac-auth__pagina">
            <aside class="ac-auth__historia" aria-label="Sobre o {{ $nome }}">
                <x-landing.foto :persona="$persona" sizes="50vw" class="ac-auth__foto" />
                <x-app-logo class="ac-auth__marca" :href="route('home')" />
                <p class="ac-auth__frase">Aluno que some é mensalidade que some.</p>
            </aside>
            <main class="ac-auth__acesso" id="conteudo">
                <x-app-logo class="ac-auth__marca ac-auth__marca--celular" :href="route('home')" />
                {{ $slot }}
            </main>
        </div>
    </body>
</html>
