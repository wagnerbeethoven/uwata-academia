@props(['title' => null])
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
        <main id="main-content" tabindex="-1">
            @if(session('status'))<x-ui.notice variant="success" live class="uwata-l-page uwata-l-page--narrow">{{ session('status') }}</x-ui.notice>@endif
            {{ $slot }}
        </main>
        @fluxScripts
    </body>
</html>
