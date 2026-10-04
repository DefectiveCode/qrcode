<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

use DefectiveCode\QrCode\Exceptions\UnknownFormat;
use DefectiveCode\QrCode\Render\Backend\GdBackend;
use DefectiveCode\QrCode\Render\Backend\SvgBackend;

class Renderers
{
    /** @var array<string, Renderer> */
    protected static array $renderers = [];

    public static function register(string $format, Renderer $renderer): void
    {
        self::$renderers[$format] = $renderer;
    }

    public static function for(string $format): Renderer
    {
        return self::$renderers[$format] ?? self::defaults()[$format] ?? throw UnknownFormat::named($format);
    }

    /**
     * @return array<string, Renderer>
     */
    protected static function defaults(): array
    {
        return [
            'svg' => new ImageRenderer(new SvgBackend),
            'png' => new ImageRenderer(new GdBackend),
        ];
    }
}
