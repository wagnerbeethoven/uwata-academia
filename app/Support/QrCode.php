<?php

declare(strict_types=1);

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/** QR code em SVG, gerado aqui mesmo: o conteúdo (chave do autenticador, carteirinha) nunca sai para serviço externo. */
final class QrCode
{
    public static function svg(string $conteudo, int $tamanho = 200): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle($tamanho, 1), new SvgImageBackEnd)))->writeString($conteudo);

        // Remove a declaração XML para poder embutir o SVG direto no HTML.
        return (string) preg_replace('/^<\?xml[^>]*\?>\s*/', '', $svg);
    }
}
