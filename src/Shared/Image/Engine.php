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

    public function png(string $bytes, int $limit): string
    {
        if (strlen($bytes) > self::BYTES) {
            throw InvalidImage::unreadable();
        }

        [$width, $height] = $this->accepts($bytes) ? $this->size($bytes) : throw InvalidImage::format();

        return $width >= 1 && $width <= $limit && $height >= 1 && $height <= $limit ? $this->decode($bytes) : throw InvalidImage::size($width, $height, $limit);
    }

    protected function format(string $bytes): ?RasterFormat
    {
        return $this->format ?? RasterFormat::detect($bytes);
    }
}
