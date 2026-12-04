<?php

namespace App\Support;

use InvalidArgumentException;
use RuntimeException;

final class ActionIcon
{
    /** @var array<string, array{icon: string, label: string}>|null */
    private static ?array $actions = null;

    /** @var array{icons: array<string, string>}|null */
    private static ?array $catalog = null;

    /** @return array{name: string, label: string, svg: string} */
    public static function for(string $action): array
    {
        self::$actions ??= json_decode(self::read('actions.json'), true, flags: JSON_THROW_ON_ERROR);
        self::$catalog ??= json_decode(self::read('lucide.json'), true, flags: JSON_THROW_ON_ERROR);
        $name = self::$actions[$action]['icon'] ?? null;

        if ($name === null || ! isset(self::$catalog['icons'][$name])) {
            throw new InvalidArgumentException("Ação sem ícone cadastrado: {$action}");
        }

        return ['name' => $name, 'label' => self::$actions[$action]['label'], 'svg' => self::$catalog['icons'][$name]];
    }

    private static function read(string $file): string
    {
        $contents = file_get_contents(resource_path('icons/'.$file));
        if ($contents === false) {
            throw new RuntimeException("Catálogo de ícones indisponível: {$file}");
        }

        return $contents;
    }
}
