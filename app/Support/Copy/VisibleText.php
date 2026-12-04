<?php

declare(strict_types=1);

namespace App\Support\Copy;

/**
 * Text a person reads, pulled from source for the copy ratchet (tests/Feature/CopyRatchetTest.php).
 *
 * Blade: text between tags, the visible attributes below (plain or bound, `:title="$a ? 'X' : 'Y'"`)
 * and the strings inside `__()`. Blade and HTML comments, `<script>`/`<style>` and every other
 * attribute (class, href, wire:*, x-*) are left out. Code (`@php … @endphp`, echoes `{{ }}`/`{!! !!}`,
 * directive arguments, `x-text`) is left out too, except its string literals that are text: not
 * identifiers (keys, route and view names, rules) nor array keys. PHP files: the same literals.
 *
 * Ignored regions are blanked byte for byte, keeping newlines, so offsets still give the right line.
 */
final class VisibleText
{
    /** Attributes whose value is shown: by the browser or by our components. */
    private const ATTRIBUTES = [
        'title', 'aria-label', 'placeholder', 'label', 'description', 'alt',
        'summary', 'detail', 'heading', 'subheading', 'hint', 'link',
        // Shown by CSS (content: attr(data-label)) on mobile tables: tables.css, exercises.css.
        'data-label',
    ];

    private const STRING = '\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*"';

    private const TAG = '/<\/?[a-zA-Z][\w:.\-]*(?:\s+[^\s"\'>\/=]+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'>]+))?)*\s*\/?>/';

    private const ATTRIBUTE = '/\s([^\s"\'>\/=]+)\s*=\s*("[^"]*"|\'[^\']*\')/';

    /** Separator left where a tag was: text on each side is a different run. */
    private const BREAK = "\x00";

    /** @return list<array{line: int, text: string}> */
    public static function fromBlade(string $source): array
    {
        $found = [];
        $source = self::blank($source, '/\{\{--.*?--\}\}|<!--.*?-->|<(script|style)\b.*?<\/\1\s*>/si');

        preg_match_all('/__\(\s*('.self::STRING.')/s', $source, $calls, PREG_OFFSET_CAPTURE);
        foreach ($calls[1] as [$literal, $offset]) {
            $found[$offset] = self::unquote($literal);
        }
        $source = self::blank($source, '/__\(\s*(?:'.self::STRING.')/s');
        // PHP code is left out, but its literal text ('XP acumulado', 'Descanso (s)') is still read.
        $source = (string) preg_replace_callback('/@php\b(?!\s*\().*?@endphp|\{\{.*?\}\}|\{!!.*?!!\}/s', function (array $m) use (&$found): string {
            $found += self::literals($m[0][0], $m[0][1], true);

            return self::spaces($m[0][0]);
        }, $source, flags: PREG_OFFSET_CAPTURE);
        $source = self::blankDirectives($source, $found);

        preg_match_all(self::TAG, $source, $tags, PREG_OFFSET_CAPTURE);
        foreach ($tags[0] as [$tag, $offset]) {
            preg_match_all(self::ATTRIBUTE, $tag, $attributes, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
            foreach ($attributes as $attribute) {
                $name = $attribute[1][0];
                [$quoted, $at] = $attribute[2];
                [$value, $at] = [substr($quoted, 1, -1), $at + 1];
                if (in_array(ltrim($name, ':'), self::ATTRIBUTES, true)) {
                    $found += str_starts_with($name, ':')
                        ? self::literals($value, $offset + $at)
                        : [$offset + $at => $value];
                } elseif ($name === 'x-text') {
                    $found += self::literals($value, $offset + $at, true);
                }
            }
            $source = substr_replace($source, self::BREAK.self::spaces(substr($tag, 1)), $offset, strlen($tag));
        }

        $at = 0;
        foreach (explode(self::BREAK, $source) as $run) {
            $start = strlen($run) - strlen(ltrim($run));
            if (trim($run) !== '') {
                $found[$at + $start] = $run;
            }
            $at += strlen($run) + 1;
        }

        return self::lines($source, $found);
    }

    /** @return list<array{line: int, text: string}> */
    public static function fromPhp(string $source): array
    {
        $found = [];
        foreach (token_get_all($source) as $token) {
            if (! is_array($token) || ! in_array($token[0], [T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE], true)) {
                continue;
            }
            $text = self::clean($token[0] === T_CONSTANT_ENCAPSED_STRING ? self::unquote($token[1]) : $token[1]);
            if ($text !== null && ! self::isIdentifier($text)) {
                $found[] = ['line' => $token[2], 'text' => $text];
            }
        }

        return $found;
    }

    /**
     * @param  array<int, string>  $found  byte offset => raw text
     * @return list<array{line: int, text: string}>
     */
    private static function lines(string $source, array $found): array
    {
        ksort($found);
        $lines = [];
        foreach ($found as $offset => $raw) {
            $text = self::clean(html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($text !== null) {
                $lines[] = ['line' => substr_count($source, "\n", 0, $offset) + 1, 'text' => $text];
            }
        }

        return $lines;
    }

    /** Whitespace collapsed; null when nothing is left to read (no letter). */
    private static function clean(string $text): ?string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', $text)));

        return preg_match('/\p{L}/u', $text) === 1 ? $text : null;
    }

    /**
     * Keys, validation rules, route and class names: no space, only lowercase or a separator.
     * Accepted limitation: a one-word lowercase literal in code (`' reps'`, `'seg'`) reads as an
     * identifier, so it is not checked; such a label only shows up in a view's text or attributes.
     */
    private static function isIdentifier(string $text): bool
    {
        return ! str_contains($text, ' ')
            && (preg_match('/^[a-z0-9_.\-|:*\/]+$/', $text) === 1 || preg_match('/[\\\\_:\/|]|\.\w/', $text) === 1);
    }

    /**
     * Literals of an expression, except array keys and subscripts. In code (not a visible attribute)
     * identifiers are skipped too: route and view names, keys, classes.
     *
     * @return array<int, string>
     */
    private static function literals(string $expression, int $base, bool $code = false): array
    {
        $found = [];
        // Every literal is matched in order (a lookahead would let a key's closing quote open a "string").
        preg_match_all('/('.self::STRING.')\s*(=>|\])?/s', $expression, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        foreach ($matches as $match) {
            [$literal, $offset] = $match[1];
            $text = self::unquote($literal);
            $after = $match[2][0] ?? '';
            $key = $after === '=>' || ($after === ']' && $offset > 0 && $expression[$offset - 1] === '[');
            if (! $key && ! ($code && self::isIdentifier(trim($text)))) {
                $found[$base + $offset] = $text;
            }
        }

        return $found;
    }

    private static function unquote(string $literal): string
    {
        $body = substr($literal, 1, -1);

        return $literal[0] === '"' ? stripcslashes($body) : strtr($body, ["\\'" => "'", '\\\\' => '\\']);
    }

    private static function blank(string $source, string $pattern): string
    {
        return (string) preg_replace_callback($pattern, fn (array $m): string => self::spaces($m[0]), $source);
    }

    /** Same length, newlines kept. */
    private static function spaces(string $text): string
    {
        return (string) preg_replace('/[^\n]/', ' ', $text);
    }

    /**
     * Blade directives (`@if (…)`, `@endif`, `@include('…', […])`) with their arguments. Alpine
     * shorthands (`@click=`, `@keydown.escape=`) and e-mail addresses are not directives. Literal
     * text in the arguments goes to $found.
     *
     * @param  array<int, string>  $found
     */
    private static function blankDirectives(string $source, array &$found): string
    {
        $offset = 0;
        while (preg_match('/(?<![\w@.])@\w+(?![\w.:=\-])/', $source, $match, PREG_OFFSET_CAPTURE, $offset) === 1) {
            [$name, $start] = $match[0];
            $end = $start + strlen($name);
            if (preg_match('/\G\s*\(/', $source, $open, 0, $end) === 1) {
                $end = self::closingParenthesis($source, $end + strlen($open[0]));
                $found += self::literals(substr($source, $start, $end - $start), $start, true);
            }
            $source = substr_replace($source, self::spaces(substr($source, $start, $end - $start)), $start, $end - $start);
            $offset = $end;
        }

        return $source;
    }

    /** Offset just after the parenthesis that closes the one opened before $at, skipping strings. */
    private static function closingParenthesis(string $source, int $at): int
    {
        $depth = 1;
        $length = strlen($source);
        while ($at < $length && $depth > 0) {
            $char = $source[$at];
            if ($char === '"' || $char === "'") {
                $close = $at + 1;
                while ($close < $length && $source[$close] !== $char) {
                    $close += $source[$close] === '\\' ? 2 : 1;
                }
                $at = $close;
            } elseif ($char === '(') {
                $depth++;
            } elseif ($char === ')') {
                $depth--;
            }
            $at++;
        }

        return min($at, $length);
    }
}
