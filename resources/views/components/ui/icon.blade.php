@props(['name', 'size' => 24])
@php
    // Ícones de traço 24×24 genéricos: [conteúdo do <svg>, pontas arredondadas].
    $icons = [
        'bell' => ['<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>', true],
        'clock' => ['<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>', true],
        'circle-check' => ['<path d="M12 22c5.52 0 10-4.48 10-10S17.52 2 12 2 2 6.48 2 12s4.48 10 10 10Z"/><path d="m9 12 2 2 4-4"/>', true],
        'message' => ['<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>', false],
        'file-text' => ['<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>', false],
        'users' => ['<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>', false],
        'chevron-right' => ['<path d="m9 18 6-6-6-6"/>', true],
        'chevron-left' => ['<path d="m15 18-6-6 6-6"/>', true],
        'chevron-down' => ['<path d="m6 9 6 6 6-6"/>', true],
        'check' => ['<path d="M20 6 9 17l-5-5"/>', true],
        'x' => ['<path d="M18 6 6 18M6 6l12 12"/>', true],
        'arrow-up' => ['<path d="M12 19V5"/><path d="m5 12 7-7 7 7"/>', true],
        'arrow-down' => ['<path d="M12 5v14"/><path d="m19 12-7 7-7-7"/>', true],
        'mail' => ['<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>', true],
        'whatsapp' => ['<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/><path d="M9 10a.5.5 0 0 0 1 0V9a.5.5 0 0 0-1 0v1a5 5 0 0 0 5 5h1a.5.5 0 0 0 0-1h-1a.5.5 0 0 0 0 1"/>', true],
        'pencil' => ['<path d="M17 3a2.85 2.85 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/>', true],
        'alert' => ['<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>', true],
    ];
    $icon = $icons[$name] ?? null;
@endphp
@if($icon)<svg viewBox="0 0 24 24" width="{{ $size }}" height="{{ $size }}" fill="none" stroke="currentColor" stroke-width="2"@if($icon[1]) stroke-linecap="round" stroke-linejoin="round"@endif>{!! $icon[0] !!}</svg>@endif