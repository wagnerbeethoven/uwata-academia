@props(['title' => null, 'description' => null, 'image' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.favicon')
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <title>{{ $title ?? config('app.name') }}</title>
        @if($description)
            <meta name="description" content="{{ $description }}">
            <meta property="og:title" content="{{ $title ?? config('app.name') }}">
            <meta property="og:description" content="{{ $description }}">
            <meta property="og:type" content="website">
            <meta property="og:locale" content="pt_BR">
            @if($image)<meta property="og:image" content="{{ $image }}">@endif
        @endif
        <link rel="preload" href="{{ Vite::asset('resources/fonts/instrument-sans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="uwata-system lp">
        <a href="#conteudo" class="uwata-skip-link">Ir para o conteúdo</a>
        {{ $slot }}
    </body>
</html>
