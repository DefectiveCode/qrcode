<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Image;

use DefectiveCode\QrCode\Exceptions\InvalidImage;

abstract class Engine
{
    public const int BYTES = 16 * 1024 * 1024;

    public function __construct(protected ?RasterFormat $format = null) {}

    abstract public function available(): bool;

    abstract public function accepts(string $bytes): bool;

    /**
     * @return array{int, int}
     */
    abstract protected function size(string $bytes): array;

    abstract protected function decode(string $bytes): string;

    /**
     * @param  array{int, int}  $size
     */
    abstract protected function shrink(string $bytes, array $size, int $longSide): Luma;

    public function png(string $bytes, int $limit): string
    {
        $this->checked($bytes, $limit);

        return $this->decode($bytes);
    }

    public function luma(string $bytes, int $limit, int $longSide): Luma
    {
        return $this->shrink($bytes, $this->checked($bytes, $limit), $longSide);
    }

    /**
     * @return array{int, int}
     */
    protected function checked(string $bytes, int $limit): array
    {
        if (strlen($bytes) > self::BYTES) {
            throw InvalidImage::unreadable();
        }

        [$width, $height] = $this->accepts($bytes) ? $this->size($bytes) : throw InvalidImage::format();

        return $width >= 1 && $width <= $limit && $height >= 1 && $height <= $limit ? [$width, $height] : throw InvalidImage::size($width, $height, $limit);
    }

    /**
     * @param  array{int, int}  $size
     * @return array{int<1, max>, int<1, max>}
     */
    protected function fitted(array $size, int $longSide): array
    {
        $ratio = min(1, $longSide / max($size));

        return [max(1, (int) round($size[0] * $ratio)), max(1, (int) round($size[1] * $ratio))];
    }

    protected function format(string $bytes): ?RasterFormat
    {
        return $this->format ?? RasterFormat::detect($bytes);
    }
}
