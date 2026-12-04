<?php

/*
 * Ratchet for resources/css (uwata-academia#10): new CSS may not add a breakpoint outside the scale, an
 * !important without a comment, a component base class styled outside its own file or a fixed
 * control height outside the tokens. What already exists is listed in tests/Fixtures/css-ratchet.json
 * and may only shrink. After cleaning up a file, refresh the list with:
 *   CSS_RATCHET_UPDATE=1 php artisan test --filter=CssRatchet
 */

const CSS_BREAKPOINTS = [640, 768, 1024, 1280, 1536];

/** @return array<string, string> path under resources/css => contents */
function ratchetStylesheets(): array
{
    $root = resource_path('css/');
    $files = [];
    foreach ([...glob($root.'components/*.css'), ...glob($root.'components/*/*.css'), ...glob($root.'layout/*.css')] as $path) {
        $files[str_replace($root, '', $path)] = file_get_contents($path);
    }
    ksort($files);

    return $files;
}

/**
 * Widths of media queries that are not on the scale. A lower bound sits on the point (min-width: 640px,
 * width >= 640px); an upper bound stops just before it (max-width: 639px or 639.98px, width < 640px),
 * so the two sides never overlap at the point itself. Range syntax is read the same way.
 */
function offScaleBreakpoints(string $css): array
{
    preg_match_all('/@media[^{]*/', $css, $queries);
    $widths = [];
    $onScale = fn (string $side, float $px): bool => collect(CSS_BREAKPOINTS)->contains(
        fn (int $n) => in_array(round($n - $px, 2), $side === 'min' ? [0.0] : [1.0, 0.02], true)
    );
    foreach ($queries[0] as $query) {
        $bounds = [];
        preg_match_all('/(min|max)-width:\s*([\d.]+)(px|rem|em)/', $query, $found, PREG_SET_ORDER);
        foreach ($found as [, $side, $value, $unit]) {
            $bounds[] = [$side, $value, $unit, 0];
        }
        // width >= 640px | width < 640px | 640px <= width: "<" excludes the point, read as the point minus 1px.
        preg_match_all('/width\s*([<>]=?)\s*([\d.]+)(px|rem|em)|([\d.]+)(px|rem|em)\s*([<>]=?)\s*width/', $query, $found, PREG_SET_ORDER);
        foreach ($found as $match) {
            [$operator, $value, $unit] = ($match[1] ?? '') !== ''
                ? [$match[1], $match[2], $match[3]]
                : [strtr($match[6], ['<' => '>', '>' => '<']), $match[4], $match[5]];
            $side = str_starts_with($operator, '>') ? 'min' : 'max';
            $shift = match ($operator) {
                '<' => -1, '>' => 1, default => 0
            };
            $bounds[] = [$side, $value, $unit, $shift];
        }
        foreach ($bounds as [$side, $value, $unit, $shift]) {
            $px = (float) $value * ($unit === 'px' ? 1 : 16) + $shift;
            if (! $onScale($side, $px)) {
                $widths[] = $side.'-'.$value.$unit;
            }
        }
    }
    sort($widths);

    return $widths;
}

/** An !important counts as explained when a comment sits in its rule's selector, before it in the block or on its line. */
function uncommentedImportants(string $css): int
{
    $count = 0;
    $offset = 0;
    while (($at = strpos($css, '!important', $offset)) !== false) {
        $offset = $at + 1;
        $before = substr($css, 0, $at);
        $open = strrpos($before, '{');
        $prelude = substr($before, (int) strrpos(substr($before, 0, $open), '}'), $open);
        $lineEnd = strpos($css, "\n", $at);
        $block = substr($css, $open, ($lineEnd === false ? strlen($css) : $lineEnd) - $open);

        if (! str_contains($prelude, '/*') && ! str_contains($block, '/*')) {
            $count++;
        }
    }

    return $count;
}

/*
 * Component base classes (#130): each family is styled, as the subject of a selector, only in its own file.
 * A class matches its family when it is the base or a BEM element/modifier of it (base__x, base--x).
 */
const CSS_COMPONENT_OWNERS = [
    'components/button.css' => ['uwata-button'],
    'components/field.css' => ['uwata-control', 'uwata-field-error', 'uwata-form-row', 'uwata-form-row-two', 'uwata-stack-form', 'uwata-inline-form', 'uwata-optional'],
    'components/link.css' => ['uwata-link'],
    'components/tabs.css' => ['uwata-tabs'],
    'components/empty.css' => ['uwata-empty'],
    'components/badge.css' => ['uwata-badge'],
    'components/section-heading.css' => ['uwata-section-heading'],
    'components/disclosure.css' => ['uwata-disclosure'],
    'components/tables.css' => ['uwata-table', 'uwata-table-wrap'],
    'components/notice.css' => ['uwata-notice'],
    'components/stat.css' => ['uwata-stats', 'uwata-stat', 'uwata-progress'],
    'components/choice.css' => ['uwata-choices', 'uwata-choice'],
    'components/steps.css' => ['uwata-steps', 'uwata-step'],
    'components/dialog.css' => ['uwata-dialog'],
    'components/avatar.css' => ['uwata-avatar'],
    'components/pagination.css' => ['uwata-pagination'],
    'components/detail-list.css' => ['uwata-detail-list'],
    'components/text.css' => ['uwata-kicker', 'uwata-text-help', 'uwata-text-caption'],
    'components/shell.css' => ['uwata-shell', 'uwata-skip', 'uwata-brand', 'uwata-hdr', 'uwata-hdr-solid', 'uwata-nav', 'uwata-nav-enter', 'uwata-ft*'],
    'layout/primitives.css' => ['uwata-l-*'],
];

/** @return list<array{0: string, 1: string}> [selector, declarations] of every style rule, comments removed. */
function cssRules(string $css): array
{
    $css = preg_replace('#/\*.*?\*/#s', '', $css);
    preg_match_all('/([^{};]+)\{([^{}]*)\}/', $css, $found, PREG_SET_ORDER);

    return array_values(array_filter(
        array_map(fn (array $m) => [trim($m[1]), $m[2]], $found),
        fn (array $rule) => ! str_starts_with($rule[0], '@'),
    ));
}

/** Selectors split at top-level commas (commas inside :is()/:not()/:has() stay). */
function selectorList(string $selector): array
{
    $parts = [];
    $depth = 0;
    $current = '';
    foreach (str_split($selector) as $char) {
        $depth += match ($char) {
            '(' => 1, ')' => -1, default => 0
        };
        if ($char === ',' && $depth === 0) {
            $parts[] = trim($current);
            $current = '';

            continue;
        }
        $current .= $char;
    }
    $parts[] = trim($current);

    return array_filter($parts);
}

/** The last compound of a selector, without functional pseudo-classes or pseudo-elements. */
function selectorSubject(string $selector): string
{
    do {
        $previous = $selector;
        $selector = preg_replace('/:(?:is|not|has|where)\([^()]*\)/', '', $selector);
    } while ($selector !== $previous);
    $selector = preg_replace('/::?[\w-]+(\([^)]*\))?/', '', $selector);
    $compounds = preg_split('/\s*[\s>+~]\s*/', trim($selector));

    return (string) end($compounds);
}

/** File that owns a class, or null when the class is not a component base. */
function componentOwner(string $class): ?string
{
    foreach (CSS_COMPONENT_OWNERS as $file => $bases) {
        foreach ($bases as $base) {
            $matches = str_ends_with($base, '*')
                ? str_starts_with($class, rtrim($base, '*'))
                : $class === $base || str_starts_with($class, $base.'__') || str_starts_with($class, $base.'--');
            if ($matches) {
                return $file;
            }
        }
    }

    return null;
}

/** Component classes styled as the subject of a selector in a file that does not own them. */
function foreignComponentSubjects(string $file, string $css): array
{
    $classes = [];
    foreach (cssRules($css) as [$selector]) {
        foreach (selectorList($selector) as $single) {
            preg_match_all('/\.(uwata-[\w-]+)/', selectorSubject($single), $found);
            foreach (array_unique($found[1]) as $class) {
                $owner = componentOwner($class);
                if ($owner !== null && $owner !== $file) {
                    $classes[] = $class;
                }
            }
        }
    }
    sort($classes);

    return $classes;
}

/**
 * Fixed height/min-height on a control (button, field, badge) instead of --control-*, --badge-* or --l-touch.
 * Textarea (content height) and checkbox/radio (box size) are not control heights.
 */
function fixedControlHeights(string $css): int
{
    $count = 0;
    foreach (cssRules($css) as [$selector, $declarations]) {
        $isControl = collect(selectorList($selector))->contains(fn (string $single) => preg_match(
            '/(^|[^\w-])(button|input|select)\b|\.uwata-(button|control|badge)\b/',
            selectorSubject($single),
        ) === 1 && preg_match('/checkbox|radio/', $single) !== 1);
        if ($isControl) {
            $count += preg_match_all('/(?<![\w-])(min-)?height\s*:\s*[\d.]+(px|rem|em)\b/', $declarations);
        }
    }

    return $count;
}

test('css adds no off-scale breakpoint, unexplained !important, foreign component style or fixed control height', function () {
    $current = [];
    foreach (ratchetStylesheets() as $file => $css) {
        $entry = array_filter([
            'breakpoints' => array_count_values(offScaleBreakpoints($css)),
            'important' => uncommentedImportants($css),
            'subjects' => array_count_values(foreignComponentSubjects($file, $css)),
            'heights' => fixedControlHeights($css),
        ]);
        if ($entry !== []) {
            $current[$file] = $entry;
        }
    }

    $baselinePath = base_path('tests/Fixtures/css-ratchet.json');
    if (getenv('CSS_RATCHET_UPDATE')) {
        file_put_contents($baselinePath, json_encode($current, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
    }
    $baseline = json_decode(file_get_contents($baselinePath), true);

    foreach ($current as $file => $entry) {
        foreach ($entry['breakpoints'] ?? [] as $width => $times) {
            expect($times)->toBeLessThanOrEqual(
                $baseline[$file]['breakpoints'][$width] ?? 0,
                "{$file}: @media {$width} is off the scale; use min-width ".implode('/', CSS_BREAKPOINTS).'px or max-width one pixel below (docs/desenvolvimento/design-system.md)'
            );
        }
        expect($entry['important'] ?? 0)->toBeLessThanOrEqual(
            $baseline[$file]['important'] ?? 0,
            "{$file}: new !important without a comment saying what it overrides"
        );
        foreach ($entry['subjects'] ?? [] as $class => $times) {
            expect($times)->toBeLessThanOrEqual(
                $baseline[$file]['subjects'][$class] ?? 0,
                "{$file}: .{$class} is styled outside ".componentOwner($class).'; change the component or use a modifier there (docs/desenvolvimento/design-system.md)'
            );
        }
        expect($entry['heights'] ?? 0)->toBeLessThanOrEqual(
            $baseline[$file]['heights'] ?? 0,
            "{$file}: new fixed height on a control; use --control-*, --badge-* or --l-touch"
        );
    }

    // Shrink the list when a file gets cleaner, so the slack cannot be reused.
    expect($current)->toEqual($baseline, 'CSS got cleaner: refresh tests/Fixtures/css-ratchet.json (see the top of this test)');
});
