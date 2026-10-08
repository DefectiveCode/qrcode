<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Image;

use GdImage;
use DefectiveCode\QrCode\Exceptions\InvalidImage;

class Bitmap
{
    protected const int TRANSPARENT = 0x7F000000;

    public static function decode(string $bytes): GdImage
    {
        if (! str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
            throw InvalidImage::format();
        }

        [$width, $height] = getimagesizefromstring($bytes) ?: throw InvalidImage::unreadable();

        if (! ($width >= 1 && $width <= Images::LIMIT && $height >= 1 && $height <= Images::LIMIT)) {
            throw InvalidImage::size($width, $height, Images::LIMIT);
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

    public static function bmp(GdImage $image): string
    {
        ob_start();
        imagebmp($image, null, false);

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
