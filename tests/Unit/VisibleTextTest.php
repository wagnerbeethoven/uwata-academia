<?php

use App\Support\Copy\VisibleText;

function visibleTexts(array $found): array
{
    return array_column($found, 'text');
}

it('finds text between tags with its line', function () {
    $found = VisibleText::fromBlade("<div>\n    <h2>Meus Treinos</h2>\n    <p>Aqui você pode\n        ver tudo.</p>\n</div>");

    expect($found)->toBe([
        ['line' => 2, 'text' => 'Meus Treinos'],
        ['line' => 3, 'text' => 'Aqui você pode ver tudo.'],
    ]);
});

it('finds visible attributes and ignores the others', function () {
    $found = VisibleText::fromBlade(
        '<x-panel title="Informações" class="reps xp-badge" wire:click="save" x-data="{ reps: 1 }">'."\n"
        .'<input placeholder="Ex.: 12 reps" aria-label="Repetições" name="reps">'."\n"
        .'<x-stat label="XP" :description="$on ? \'Ligado\' : \'Desligado\'" />'."\n"
        .'<td data-label="Pontos" data-tour="reps">{{ $n }}</td>'
    );

    expect(visibleTexts($found))->toBe(['Informações', 'Ex.: 12 reps', 'Repetições', 'XP', 'Ligado', 'Desligado', 'Pontos'])
        ->and(array_column($found, 'line'))->toBe([1, 2, 2, 3, 3, 3, 4]);
});

it('ignores blade comments, php blocks, scripts, echoes and directives', function () {
    $found = VisibleText::fromBlade(<<<'BLADE'
        {{-- Meus Treinos com sucesso --}}
        @php
            $label = 'personal';
        @endphp
        <a href="{{ route('sessions.reps') }}" class="xp">Abrir {{ $xp->reps }}</a>
        @if ($user->isTrainer('personal'))
            <span>{!! $html !!}</span>
        @endif
        <script>const label = 'wearable';</script>
        <style>.reps { color: red; }</style>
        <p>Fale com professor@uwata.local</p>
        BLADE);

    expect(visibleTexts($found))->toBe(['Abrir', 'Fale com professor@uwata.local']);
});

it('extracts the strings inside translation calls', function () {
    $found = VisibleText::fromBlade("<h1>{{ __('Salvo com sucesso') }}</h1>\n<x-a :title=\"__('Aluno(s)')\" />");

    expect($found)->toBe([
        ['line' => 1, 'text' => 'Salvo com sucesso'],
        ['line' => 2, 'text' => 'Aluno(s)'],
    ]);
});

it('reads literal text inside code but not keys or names', function () {
    $found = VisibleText::fromBlade(<<<'BLADE'
        <b>{{ $done ? 'Concluída' : $row['xp'] }}</b>
        @php $m = ['xp' => 'XP acumulado', 'view' => 'partials.xp-rules']; @endphp
        @foreach(['reps' => 'Reps'] as $k => $v) @include('partials.xp-rules') @endforeach
        <span x-text="open ? 'Descanso (s)' : label" x-show="tab === 'reps'"></span>
        BLADE);

    expect($found)->toBe([
        ['line' => 1, 'text' => 'Concluída'],
        ['line' => 2, 'text' => 'XP acumulado'],
        ['line' => 3, 'text' => 'Reps'],
        ['line' => 4, 'text' => 'Descanso (s)'],
    ]);
});

it('skips text without letters', function () {
    expect(VisibleText::fromBlade('<span>·</span><b> 12 </b><i>&nbsp;</i>'))->toBe([]);
});

it('finds string literals in php and skips identifiers and comments', function () {
    $found = VisibleText::fromPhp(<<<'PHP'
        <?php
        // Meus Treinos
        /** personal trainer */
        return [
            'reps' => 'required|integer',
            'route' => route('sessions.show'),
            'title' => 'Ganhe XP',
            'body' => "Salvo com sucesso, {$name}!",
        ];
        PHP);

    expect($found)->toBe([
        ['line' => 7, 'text' => 'Ganhe XP'],
        ['line' => 8, 'text' => 'Salvo com sucesso,'],
    ]);
});
