<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Image;

use DefectiveCode\QrCode\Exceptions\InvalidImage;

class GdEngine extends Engine
{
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
        $image = ($this->format($bytes) === RasterFormat::Tga
            ? @imagecreatefromtga('data://image/x-tga;base64,'.base64_encode($bytes))
            : @imagecreatefromstring($bytes)) ?: throw InvalidImage::unreadable();

        imagepalettetotruecolor($image);
        imagesavealpha($image, true);

        return Bitmap::png($image);
    }
}
