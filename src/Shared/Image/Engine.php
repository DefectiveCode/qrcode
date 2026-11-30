<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Image;

use Throwable;
use DefectiveCode\QrCode\Exceptions\InvalidImage;

abstract class Engine
{
    public const int BYTES = 16 * 1024 * 1024;

    protected const int SCANS = 100;

    protected const int SCAN_BYTES = 8;

    protected const int PNG_BYTES = 4;

    protected const string UNSUPPORTED = '/no (decode delegate|decoding plugin)|unsupported (feature|codec|compression|image type)|not in a known format|compression .* not configured/i';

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
        $size = $this->checked($bytes, $limit);
        $this->budget($size, $this->heap($bytes, $size) + $size[0] * $size[1] * self::PNG_BYTES);

        return $this->decode($bytes);
    }

    public function luma(string $bytes, int $limit, int $longSide): Luma
    {
        $size = $this->checked($bytes, $limit);
        [$width, $height] = $this->fitted($size, $longSide);
        $this->budget($size, $this->heap($bytes, $size) + $width * $height * self::SCAN_BYTES);

        return $this->shrink($bytes, $size, $longSide);
    }

    /**
     * @return array{int, int}
     */
    protected function checked(string $bytes, int $limit): array
    {
        if (strlen($bytes) > self::BYTES || ($this->format($bytes) === RasterFormat::Jpeg && substr_count($bytes, "\xFF\xDA") > self::SCANS)) {
            throw InvalidImage::unreadable();
        }

        [$width, $height] = $this->accepts($bytes) ? $this->size($bytes) : throw InvalidImage::format();

        return $width >= 1 && $width <= $limit && $height >= 1 && $height <= $limit ? [$width, $height] : throw InvalidImage::size($width, $height, $limit);
    }

    /**
     * @param  array{int, int}  $size
     */
    protected function heap(string $bytes, array $size): int
    {
        return 0;
    }

    /**
     * @param  array{int, int}  $size
     */
    protected function budget(array $size, int $needed): void
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));
        $free = $limit < 0 ? PHP_INT_MAX : $limit - memory_get_usage(true);

        if ($needed > $free) {
            throw InvalidImage::memory($size[0], $size[1], $needed, $free);
        }
    }

    protected function failure(Throwable $thrown): InvalidImage
    {
        return preg_match(self::UNSUPPORTED, $thrown->getMessage()) === 1 ? InvalidImage::format() : InvalidImage::unreadable();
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
