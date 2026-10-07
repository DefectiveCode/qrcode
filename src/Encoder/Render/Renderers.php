<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use Jcupitt\Vips\Image;
use Jcupitt\Vips\Config;
use DefectiveCode\QrCode\Shared\Rescue;
use Jcupitt\Vips\Exception as VipsException;
use DefectiveCode\QrCode\Exceptions\UnknownFormat;
use DefectiveCode\QrCode\Encoder\Render\Formats\Bmp;
use DefectiveCode\QrCode\Encoder\Render\Formats\Eps;
use DefectiveCode\QrCode\Encoder\Render\Formats\Gif;
use DefectiveCode\QrCode\Encoder\Render\Formats\Png;
use DefectiveCode\QrCode\Encoder\Render\Formats\Svg;
use DefectiveCode\QrCode\Encoder\Render\Formats\Avif;
use DefectiveCode\QrCode\Encoder\Render\Formats\Jpeg;
use DefectiveCode\QrCode\Encoder\Render\Formats\Tiff;
use DefectiveCode\QrCode\Encoder\Render\Formats\WebP;
use DefectiveCode\QrCode\Exceptions\UnsupportedFormat;
use DefectiveCode\QrCode\Encoder\Render\Backend\Backend;
use DefectiveCode\QrCode\Encoder\Render\Backend\GdBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\EpsBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\SvgBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\VipsBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\ImagickBackend;

class Renderers
{
    /** @var array<string, Renderer> */
    protected static array $renderers = [];

    /** @var array<string, Backend> */
    protected static array $backends = [];

    public static function register(string $format, Renderer $renderer): void
    {
        self::$renderers[$format] = $renderer;
    }

    public static function for(string|Format $format): Renderer
    {
        return is_string($format)
            ? self::$renderers[$format] ?? static::renderer(static::format($format))
            : static::renderer($format);
    }

    public static function engine(string $format, Backend $backend): void
    {
        self::$backends[static::format($format)->name()] = $backend;
    }

    /**
     * @return list<Backend>
     */
    public static function engines(): array
    {
        return array_values(array_filter([
            static::vipsLoads() ? new VipsBackend : null,
            static::imagickLoaded() ? new ImagickBackend : null,
            static::gdLoaded() ? new GdBackend : null,
        ]));
    }

    protected static function renderer(Format $format): Renderer
    {
        return new ImageRenderer(self::$backends[$format->name()] ??= static::backend($format), $format);
    }

    protected static function backend(Format $format): Backend
    {
        return collect([new SvgBackend, new EpsBackend, ...static::engines()])
            ->first(fn (Backend $backend) => $backend->supports($format))
            ?? throw UnsupportedFormat::anywhere($format);
    }

    protected static function format(string $format): Format
    {
        return match ($format) {
            'svg' => new Svg,
            'png' => new Png,
            'jpeg', 'jpg' => new Jpeg,
            'gif' => new Gif,
            'webp' => new WebP,
            'avif' => new Avif,
            'tiff', 'tif' => new Tiff,
            'bmp' => new Bmp,
            'eps' => new Eps,
            default => throw UnknownFormat::named($format),
        };
    }

    public static function vipsLoads(): bool
    {
        if (! class_exists(Config::class)) {
            return false;
        }

        return Rescue::from(VipsException::class, fn () => Config::version() !== '' && Image::findLoadBuffer('<svg xmlns="http://www.w3.org/2000/svg"/>') === 'VipsForeignLoadSvgBuffer', false);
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
