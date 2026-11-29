<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Image;

use GdImage;
use DefectiveCode\QrCode\Exceptions\InvalidImage;

class Bitmap
{
    protected const int LIMIT = 2048;

    protected const int BYTES = 16 * 1024 * 1024;

    protected const int TRANSPARENT = 0x7F000000;

    public static function read(string $path): string
    {
        if (str_contains($path, '://') || ! is_file($path) || ! is_readable($path) || filesize($path) > self::BYTES) {
            throw InvalidImage::unreadable();
        }

        return file_get_contents($path, length: self::BYTES) ?: throw InvalidImage::unreadable();
    }

    public static function decode(string $bytes): GdImage
    {
        $allowed = collect(["\x89PNG\r\n\x1a\n", "\xFF\xD8\xFF", 'GIF87a', 'GIF89a'])->contains(fn (string $magic) => str_starts_with($bytes, $magic))
            || (str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP');

        if (! $allowed) {
            throw InvalidImage::format();
        }

        [$width, $height] = getimagesizefromstring($bytes) ?: throw InvalidImage::unreadable();

        if (! ($width >= 1 && $width <= self::LIMIT && $height >= 1 && $height <= self::LIMIT)) {
            throw InvalidImage::size($width, $height, self::LIMIT);
        }

        $image = @imagecreatefromstring($bytes) ?: throw InvalidImage::unreadable();

        imagesavealpha($image, true);

        return $image;
    }

    public static function png(GdImage $image): string
    {
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    /**
     * @param  int<1, max>  $width
     * @param  int<1, max>|null  $height
     */
    public static function canvas(int $width, ?int $height = null): GdImage
    {
        $canvas = imagecreatetruecolor($width, $height ?? $width);

        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefilledrectangle($canvas, 0, 0, imagesx($canvas) - 1, imagesy($canvas) - 1, self::TRANSPARENT);

        return $canvas;
    }

    /**
     * @param  int<1, max>  $max
     */
    public static function bounded(GdImage $image, int $max): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $ratio = min(1, $max / max($width, $height));
        $bounded = self::canvas(max(1, (int) round($width * $ratio)), max(1, (int) round($height * $ratio)));

        imagecopyresampled($bounded, $image, 0, 0, 0, 0, imagesx($bounded), imagesy($bounded), $width, $height);

        return $bounded;
    }
}
