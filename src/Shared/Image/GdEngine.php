<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Image;

use GdImage;
use DefectiveCode\QrCode\Exceptions\InvalidImage;

class GdEngine extends Engine
{
    protected const int SOURCE_BYTES = 8;

    protected const int JPEG_BYTES = 5;

    protected const int CANVAS_BYTES = 4;

    public function available(): bool
    {
        return extension_loaded('gd');
    }

    public function accepts(string $bytes): bool
    {
        $type = $this->format($bytes)?->gd();

        return $type !== null && (imagetypes() & $type) !== 0;
    }

    public function png(string $bytes, int $limit): string
    {
        return parent::png($bytes, min($limit, Images::LIMIT));
    }

    protected function size(string $bytes): array
    {
        if ($this->format($bytes) === RasterFormat::Tga) {
            $header = str_pad(substr($bytes, 12, 4), 4, "\0");

            return [ord($header[0]) | ord($header[1]) << 8, ord($header[2]) | ord($header[3]) << 8];
        }

        [$width, $height] = @getimagesizefromstring($bytes) ?: throw InvalidImage::unreadable();

        return [$width, $height];
    }

    protected function decode(string $bytes): string
    {
        $image = $this->image($bytes);

        imagepalettetotruecolor($image);
        imagesavealpha($image, true);

        return Bitmap::png($image);
    }

    protected function shrink(string $bytes, array $size, int $longSide): Luma
    {
        [$width, $height] = $this->fitted($size, $longSide);
        $needed = $size[0] * $size[1] * ($this->format($bytes) === RasterFormat::Jpeg ? self::JPEG_BYTES : self::SOURCE_BYTES) + $width * $height * self::CANVAS_BYTES;
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));
        $free = $limit < 0 ? PHP_INT_MAX : $limit - memory_get_usage(true);

        if ($needed > $free) {
            throw InvalidImage::memory($size[0], $size[1], $needed, $free);
        }

        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, 0xFFFFFF);
        imagecopyresampled($image, $this->image($bytes), 0, 0, 0, 0, $width, $height, $size[0], $size[1]);
        imagefilter($image, IMG_FILTER_GRAYSCALE);

        /** @var int<1, max> $stride */
        $stride = (3 * $width + 3) & ~3;
        $rows = str_split(substr(Bitmap::bmp($image), 54), $stride);

        return new Luma($width, $height, implode(array_reverse(array_map(fn (string $row) => (string) preg_replace('/(.)../s', '$1', substr($row, 0, 3 * $width)), $rows))), $size[0] / $width);
    }

    protected function image(string $bytes): GdImage
    {
        return ($this->format($bytes) === RasterFormat::Tga
            ? @imagecreatefromtga('data://image/x-tga;base64,'.base64_encode($bytes))
            : @imagecreatefromstring($bytes)) ?: throw InvalidImage::unreadable();
    }
}
