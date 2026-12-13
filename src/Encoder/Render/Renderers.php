<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use Illuminate\Support\LazyCollection;
use DefectiveCode\QrCode\Shared\Image\Vips;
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
    protected static array $pins = [];

    /** @var array<string, Backend|null> */
    protected static array $selected = [];

    public static function register(string $format, Renderer $renderer): void
    {
        self::$renderers[static::canonical($format)] = $renderer;
    }

    public static function for(string|Format $format): Renderer
    {
        $registered = self::$renderers[static::canonical(is_string($format) ? $format : $format->name())] ?? null;

        return $registered ?? static::renderer(is_string($format) ? static::format($format) : $format);
    }

    public static function engine(string|Format $format, Backend $backend): void
    {
        self::$pins[is_string($format) ? static::format($format)->name() : $format->name()] = $backend;
    }

    public static function flush(): void
    {
        self::$renderers = [];
        self::$pins = [];
        self::$selected = [];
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
        $pinned = self::$pins[$format->name()] ?? null;

        return new ImageRenderer($pinned === null ? static::backend($format) : static::pinned($pinned, $format), $format);
    }

    protected static function pinned(Backend $backend, Format $format): Backend
    {
        return match (true) {
            $backend instanceof ImagickBackend && extension_loaded('imagick') && ! $backend::current() => throw UnsupportedFormat::imageMagick6(),
            $backend->supports($format) => $backend,
            default => throw UnsupportedFormat::on($backend, $format),
        };
    }

    protected static function backend(Format $format): Backend
    {
        $key = serialize($format);

        if (! array_key_exists($key, self::$selected)) {
            self::$selected[$key] = LazyCollection::make(function () {
                yield new SvgBackend;
                yield new EpsBackend;
                yield from static::engines();
            })->first(fn (Backend $backend) => $backend->supports($format));
        }

        return self::$selected[$key] ?? throw UnsupportedFormat::anywhere($format);
    }

    protected static function canonical(string $format): string
    {
        return match ($format) {
            'jpg' => 'jpeg',
            'tif' => 'tiff',
            default => $format,
        };
    }

    protected static function format(string $format): Format
    {
        return match (static::canonical($format)) {
            'svg' => new Svg,
            'png' => new Png,
            'jpeg' => new Jpeg,
            'gif' => new Gif,
            'webp' => new WebP,
            'avif' => new Avif,
            'tiff' => new Tiff,
            'bmp' => new Bmp,
            'eps' => new Eps,
            default => throw UnknownFormat::named($format),
        };
    }

    public static function vipsLoads(): bool
    {
        return Vips::available();
    }

    protected static function imagickLoaded(): bool
    {
        return extension_loaded('imagick') && ImagickBackend::current();
    }

    protected static function gdLoaded(): bool
    {
        return extension_loaded('gd');
    }
}
