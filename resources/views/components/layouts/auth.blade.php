@props(['title' => null])
@php
    $persona = \App\Support\PersonaDaLanding::sortear(request()->query('persona'));
    $nome = config('app.name');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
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
                <x-app-logo class="ac-auth__marca" :href="route('home')" />
                <p class="ac-auth__frase">A academia inteira no mesmo aluno, do treino ao Pix.</p>
                <picture class="ac-auth__foto">
                    <source type="image/avif" srcset="{{ asset('img/landing/pessoas/'.$persona['slug'].'-1264.avif') }}">
                    <img src="{{ asset('img/landing/pessoas/'.$persona['slug'].'-760.webp') }}" width="760" height="510" alt="{{ ucfirst($persona['descricao']) }} conversam de frente um para o outro, sorrindo, numa academia de paredes verdes e plantas." fetchpriority="low">
                </picture>
            </aside>
            <main class="ac-auth__acesso" id="conteudo">
                <x-app-logo class="ac-auth__marca ac-auth__marca--celular" :href="route('home')" />
                {{ $slot }}
            </main>
        </div>
    </body>
</html>
