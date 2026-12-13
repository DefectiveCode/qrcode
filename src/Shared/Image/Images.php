<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Image;

use Closure;
use Throwable;
use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Shared\Rescue;
use DefectiveCode\QrCode\Exceptions\InvalidImage;

class Images
{
    public const int LIMIT = 2048;

    public static function png(string $bytes, int $limit): string
    {
        return static::decoded($bytes, fn (Engine $engine) => $engine->png($bytes, $limit));
    }

    public static function luma(string $bytes, int $limit, int $longSide): Luma
    {
        return static::decoded($bytes, fn (Engine $engine) => $engine->luma($bytes, $limit, $longSide));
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
        if (str_contains($path, '://') || preg_match('#^(\\\\\\\\|//)#', $path) === 1 || ! is_file($path)) {
            throw InvalidImage::unreadable();
        }

        $bytes = @file_get_contents($path, length: Engine::BYTES + 1) ?: throw InvalidImage::unreadable();

        if (strlen($bytes) > Engine::BYTES) {
            throw InvalidImage::unreadable();
        }

        return strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'tga' ? self::targa($bytes) : $bytes;
    }

    protected static function targa(string $bytes): string
    {
        return static::decoded($bytes, fn (Engine $engine) => $engine->png($bytes, self::LIMIT), RasterFormat::Tga);
    }

    /**
     * @template TValue
     *
     * @param  Closure(Engine): TValue  $decode
     * @return TValue
     */
    protected static function decoded(string $bytes, Closure $decode, ?RasterFormat $format = null): mixed
    {
        return static::engines($format)
            ->lazy()
            ->filter(fn (Engine $engine) => $engine->accepts($bytes))
            ->map(fn (Engine $engine) => Rescue::from(InvalidImage::class, fn () => $decode($engine), fn (Throwable $refusal) => $refusal->getCode() === InvalidImage::FORMAT ? null : throw $refusal))
            ->first(fn (mixed $decoded) => $decoded !== null) ?? throw InvalidImage::format();
    }
}
