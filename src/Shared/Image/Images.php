<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Image;

use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Exceptions\InvalidImage;

class Images
{
    public const int LIMIT = 2048;

    protected const int TARGA = 8192;

    public static function png(string $bytes, int $limit): string
    {
        return (self::engines()->first(fn (Engine $engine) => $engine->accepts($bytes)) ?? throw InvalidImage::format())->png($bytes, $limit);
    }

    public static function luma(string $bytes, int $limit, int $longSide): Luma
    {
        return (self::engines()->first(fn (Engine $engine) => $engine->accepts($bytes)) ?? throw InvalidImage::format())->luma($bytes, $limit, $longSide);
    }

    /**
     * @return Collection<int, Engine>
     */
    public static function engines(?RasterFormat $format = null): Collection
    {
        return collect([new VipsEngine($format), new ImagickEngine($format), new GdEngine($format)])->filter(fn (Engine $engine) => $engine->available())->values();
    }

    public static function read(string $path): string
    {
        if (str_contains($path, '://') || ! is_file($path) || ! is_readable($path) || filesize($path) > Engine::BYTES) {
            throw InvalidImage::unreadable();
        }

        $bytes = file_get_contents($path, length: Engine::BYTES) ?: throw InvalidImage::unreadable();

        return strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'tga' ? self::targa($bytes) : $bytes;
    }

    protected static function targa(string $bytes): string
    {
        return (self::engines(RasterFormat::Tga)->first(fn (Engine $engine) => $engine->accepts($bytes)) ?? throw InvalidImage::format())->png($bytes, self::TARGA);
    }
}
