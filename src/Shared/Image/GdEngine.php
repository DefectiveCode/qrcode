<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Image;

use GdImage;
use DefectiveCode\QrCode\Exceptions\InvalidImage;

class GdEngine extends Engine
{
    protected const int PIXELS = 16_000_000;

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
        if ($size[0] * $size[1] > self::PIXELS) {
            throw InvalidImage::pixels($size[0], $size[1], self::PIXELS);
        }

        [$width, $height] = $this->fitted($size, $longSide);
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, 0xFFFFFF);
        imagecopyresampled($image, $this->image($bytes), 0, 0, 0, 0, $width, $height, $size[0], $size[1]);
        imagefilter($image, IMG_FILTER_GRAYSCALE);
        $bmp = Bitmap::bmp($image);
        /** @var array{1: int} $offset */
        $offset = unpack('V', $bmp, 10);
        $rows = array_reverse(array_map(fn (string $row) => substr($row, 0, $width * 3), str_split(substr($bmp, $offset[1]), max(4, $width * 3 + 3 & ~3))));

        return new Luma($width, $height, (string) preg_replace('/..(.)/s', '$1', implode($rows)), $size[0] / $width);
    }

    protected function image(string $bytes): GdImage
    {
        return ($this->format($bytes) === RasterFormat::Tga
            ? @imagecreatefromtga('data://image/x-tga;base64,'.base64_encode($bytes))
            : @imagecreatefromstring($bytes)) ?: throw InvalidImage::unreadable();
    }
}
