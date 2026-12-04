<?php

use App\Support\Copy\VisibleText;

/*
 * Ratchet for UI copy (docs/desenvolvimento/padroes.md): visible text may not add a forbidden
 * term. What already exists is listed in tests/Fixtures/copy-ratchet.json as
 * { "path/do/arquivo": { "termo": ocorrências } } — counts, not lines, so edits elsewhere in a file
 * do not break it — and may only shrink. After cleaning up a file, refresh the list with:
 *   COPY_RATCHET_UPDATE=1 php artisan test --filter=CopyRatchet
 *
 * Text comes from App\Support\Copy\VisibleText: Blade views (except legal texts) and string
 * literals in the PHP below. Blog posts live in resources/content and the database, not here.
 * Matching ignores case. To forbid a new term, add one line to COPY_RATCHET_TERMS.
 */

/** Fixture label => pattern, matched against each visible text. */
const COPY_RATCHET_TERMS = [
    'com sucesso' => '/com sucesso/iu',
    '(s)' => '/\(s\)/iu',
    'Nenhum item encontrado' => '/Nenhum item encontrado/iu',
    'Aqui você pode' => '/Aqui você pode/iu',
    'título Informações' => '/^Informações:?$/iu',
    'feedback' => '/feedback/iu',
];

/** Termo => prefixos de caminho em que ele continua valendo (telas que só a equipe vê). */
const COPY_RATCHET_ALLOWED_IN = [
    'feedback' => ['resources/views/admin/'],
];

/** PHP whose string literals reach the screen or an email. Entra aqui o que for criado (Notifications, Enums, Requests). */
const COPY_RATCHET_PHP = [
    'app/Enums',
    'app/Notifications',
    'app/Http/Requests',
];

/** Views left out: legal texts change only with a new version of the terms. */
const COPY_RATCHET_SKIP = ['resources/views/legal/'];

/** @return array<string, list<array{line: int, text: string}>> path => visible texts */
function copyRatchetSources(): array
{
    $relative = fn (string $path): string => str_replace('\\', '/', substr($path, strlen(base_path()) + 1));
    $sources = [];

    $views = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views'), FilesystemIterator::SKIP_DOTS));
    foreach ($views as $file) {
        $path = $relative($file->getPathname());
        if (str_ends_with($path, '.blade.php') && ! str_starts_with($path, COPY_RATCHET_SKIP[0])) {
            $sources[$path] = VisibleText::fromBlade(file_get_contents($file->getPathname()));
        }
    }

    foreach (COPY_RATCHET_PHP as $entry) {
        if (! file_exists(base_path($entry))) {
            continue;
        }
        $paths = is_dir(base_path($entry))
            ? iterator_to_array(new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path($entry), FilesystemIterator::SKIP_DOTS)))
            : [base_path($entry) => new SplFileInfo(base_path($entry))];
        foreach ($paths as $file) {
            if (str_ends_with($file->getPathname(), '.php')) {
                $sources[$relative($file->getPathname())] = VisibleText::fromPhp(file_get_contents($file->getPathname()));
            }
        }
    }
    ksort($sources);

    return $sources;
}

/**
 * @param  list<array{line: int, text: string}>  $texts
 * @return list<array{line: int, term: string}>
 */
function copyRatchetHits(array $texts, string $file = ''): array
{
    $hits = [];
    foreach ($texts as ['line' => $line, 'text' => $text]) {
        foreach (COPY_RATCHET_TERMS as $term => $pattern) {
            foreach (COPY_RATCHET_ALLOWED_IN[$term] ?? [] as $prefix) {
                if ($file !== '' && str_starts_with($file, $prefix)) {
                    continue 2;
                }
            }
            $times = preg_match_all($pattern, $text);
            for ($i = 0; $i < $times; $i++) {
                $hits[] = ['line' => $line, 'term' => $term];
            }
        }
    }

    return $hits;
}

/**
 * @param  array<string, list<array{line: int, term: string}>>  $hitsByFile
 * @return array<string, array<string, int>>
 */
function copyRatchetCounts(array $hitsByFile): array
{
    $counts = [];
    foreach ($hitsByFile as $file => $hits) {
        if ($hits !== []) {
            $counts[$file] = array_count_values(array_column($hits, 'term'));
            ksort($counts[$file]);
        }
    }
    ksort($counts);

    return $counts;
}

/**
 * New occurrences (file:line: term) and fixture entries that no longer exist.
 *
 * @param  array<string, list<array{line: int, term: string}>>  $hitsByFile
 * @param  array<string, array<string, int>>  $baseline
 * @return list<string>
 */
function copyRatchetProblems(array $hitsByFile, array $baseline): array
{
    $current = copyRatchetCounts($hitsByFile);
    $problems = [];

    foreach ($current as $file => $terms) {
        foreach ($terms as $term => $times) {
            $allowed = $baseline[$file][$term] ?? 0;
            if ($times > $allowed) {
                foreach ($hitsByFile[$file] as $hit) {
                    if ($hit['term'] === $term) {
                        $problems[] = "{$file}:{$hit['line']}: {$term} ({$times} no arquivo, fixture permite {$allowed}; ver docs/desenvolvimento/padroes.md)";
                    }
                }
            }
        }
    }

    foreach ($baseline as $file => $terms) {
        foreach ($terms as $term => $allowed) {
            $times = $current[$file][$term] ?? 0;
            if ($times < $allowed) {
                $problems[] = "{$file}: {$term} caiu de {$allowed} para {$times}; remova do fixture (COPY_RATCHET_UPDATE=1 php artisan test --filter=CopyRatchet)";
            }
        }
    }

    return $problems;
}

it('reports a new forbidden term as file:line: term', function () {
    $hits = ['resources/views/a.blade.php' => copyRatchetHits([
        ['line' => 3, 'text' => 'Salvo com sucesso'],
        ['line' => 9, 'text' => 'Informações'],
        ['line' => 10, 'text' => 'Informações do aluno'],
    ])];

    expect(copyRatchetProblems($hits, []))->toBe([
        'resources/views/a.blade.php:3: com sucesso (1 no arquivo, fixture permite 0; ver docs/desenvolvimento/padroes.md)',
        'resources/views/a.blade.php:9: título Informações (1 no arquivo, fixture permite 0; ver docs/desenvolvimento/padroes.md)',
    ]);
});

it('matches every forbidden term without regard to case', function (string $text, string $term) {
    expect(array_column(copyRatchetHits([['line' => 1, 'text' => $text]]), 'term'))->toContain($term);
})->with([
    ['Salvo COM SUCESSO.', 'com sucesso'],
    ['aluno(s)', '(s)'],
    ['Nenhum item encontrado.', 'Nenhum item encontrado'],
    ['Aqui você pode ver', 'Aqui você pode'],
    ['informações:', 'título Informações'],
    ['Meus FEEDBACKS', 'feedback'],
]);

it('lets feedback stand only in admin views', function () {
    $texts = [['line' => 1, 'text' => 'Feedback do app']];

    expect(array_column(copyRatchetHits($texts, 'resources/views/admin/feedback.blade.php'), 'term'))->toBe([])
        ->and(array_column(copyRatchetHits($texts, 'resources/views/more/index.blade.php'), 'term'))->toBe(['feedback']);
});

it('accepts occurrences listed in the fixture', function () {
    $hits = ['resources/views/a.blade.php' => copyRatchetHits([['line' => 3, 'text' => 'Salvo com sucesso']])];

    expect(copyRatchetProblems($hits, ['resources/views/a.blade.php' => ['com sucesso' => 1]]))->toBe([]);
});

it('fails when the fixture lists an occurrence that no longer exists', function () {
    expect(copyRatchetProblems([], ['resources/views/a.blade.php' => ['com sucesso' => 1]]))->toBe([
        'resources/views/a.blade.php: com sucesso caiu de 1 para 0; remova do fixture (COPY_RATCHET_UPDATE=1 php artisan test --filter=CopyRatchet)',
    ]);
});

test('visible copy adds no forbidden term', function () {
    $sources = copyRatchetSources();
    $hitsByFile = array_combine(array_keys($sources), array_map(copyRatchetHits(...), $sources, array_keys($sources)));

    $baselinePath = base_path('tests/Fixtures/copy-ratchet.json');
    if (getenv('COPY_RATCHET_UPDATE')) {
        file_put_contents($baselinePath, json_encode(copyRatchetCounts($hitsByFile), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
    }
    $baseline = json_decode(file_get_contents($baselinePath), true);

    expect(copyRatchetProblems($hitsByFile, $baseline))->toBe([]);
});
