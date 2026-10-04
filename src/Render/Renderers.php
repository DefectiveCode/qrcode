<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

use Jcupitt\Vips\Config;
use Jcupitt\Vips\Exception;
use DefectiveCode\QrCode\Render\Backend\Backend;
use DefectiveCode\QrCode\Exceptions\UnknownFormat;
use DefectiveCode\QrCode\Render\Backend\GdBackend;
use DefectiveCode\QrCode\Render\Backend\SvgBackend;
use DefectiveCode\QrCode\Render\Backend\VipsBackend;
use DefectiveCode\QrCode\Render\Backend\ImagickBackend;

class Renderers
{
    /** @var array<string, Renderer> */
    protected static array $renderers = [];

    protected static ?Backend $raster = null;

    public static function register(string $format, Renderer $renderer): void
    {
        self::$renderers[$format] = $renderer;
    }

    public static function for(string $format): Renderer
    {
        return self::$renderers[$format] ?? static::defaults()[$format] ?? throw UnknownFormat::named($format);
    }

    /**
     * @return array<string, Renderer>
     */
    protected static function defaults(): array
    {
        return [
            'svg' => new ImageRenderer(new SvgBackend),
            'png' => new ImageRenderer(self::$raster ??= static::raster()),
        ];
    }

    protected static function raster(): Backend
    {
        return match (true) {
            static::vipsLoads() => new VipsBackend,
            static::imagickLoaded() => new ImagickBackend,
            default => new GdBackend,
        };
    }

    protected static function vipsLoads(): bool
    {
        if (! class_exists(Config::class) || ! extension_loaded('ffi') || ! in_array(strtolower((string) ini_get('ffi.enable')), ['1', 'true', 'on'], true)) {
            return false;
        }

        try {
            return Config::version() !== '';
        } catch (Exception) {
            return false;
        }
    }

    protected static function imagickLoaded(): bool
    {
        return extension_loaded('imagick');
    }
}
