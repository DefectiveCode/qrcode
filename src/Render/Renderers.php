<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

use Jcupitt\Vips\Image;
use Jcupitt\Vips\Config;
use Jcupitt\Vips\Exception as VipsException;
use DefectiveCode\QrCode\Render\Backend\Backend;
use DefectiveCode\QrCode\Exceptions\UnknownFormat;
use DefectiveCode\QrCode\Render\Backend\GdBackend;
use DefectiveCode\QrCode\Exceptions\NoRasterEngine;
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
        return self::$renderers[$format] ?? match ($format) {
            'svg' => new ImageRenderer(new SvgBackend),
            'png' => new ImageRenderer(self::$raster ??= static::raster()),
            default => throw UnknownFormat::named($format),
        };
    }

    protected static function raster(): Backend
    {
        return match (true) {
            static::vipsLoads() => new VipsBackend,
            static::imagickLoaded() => new ImagickBackend,
            static::gdLoaded() => new GdBackend,
            default => throw NoRasterEngine::available(),
        };
    }

    protected static function vipsLoads(): bool
    {
        if (! class_exists(Config::class)) {
            return false;
        }

        try {
            return Config::version() !== '' && Image::findLoadBuffer('<svg xmlns="http://www.w3.org/2000/svg"/>') === 'VipsForeignLoadSvgBuffer';
        } catch (VipsException) {
            return false;
        }
    }

    protected static function imagickLoaded(): bool
    {
        return extension_loaded('imagick');
    }

    protected static function gdLoaded(): bool
    {
        return extension_loaded('gd');
    }
}
