<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

/**
 * Valida as props das peças de layout (`x-layout.*`, épico #113): valor fora do vocabulário quebra
 * a renderização em vez de gerar uma classe que não existe no CSS.
 */
final class LayoutProps
{
    public const GAPS = ['xs', 'sm', 'md', 'base', 'lg', 'xl'];

    public const TAGS = ['a', 'div', 'section', 'article', 'aside', 'header', 'footer', 'nav', 'main', 'ul', 'ol', 'li', 'form', 'fieldset', 'dl'];

    /**
     * @param  list<string>  $allowed
     */
    public static function assert(string $prop, mixed $value, array $allowed): void
    {
        if (! in_array($value, $allowed, true)) {
            throw new InvalidArgumentException("Valor inválido para {$prop} na peça de layout.");
        }
    }

    public static function assertGap(mixed $gap): void
    {
        self::assert('gap', $gap, self::GAPS);
    }

    public static function assertTag(mixed $tag): void
    {
        self::assert('as', $tag, self::TAGS);
    }
}
