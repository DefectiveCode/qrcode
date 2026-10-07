<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Image;

use Imagick;
use ImagickException;
use DefectiveCode\QrCode\Shared\Rescue;
use DefectiveCode\QrCode\Exceptions\InvalidImage;

class ImagickEngine extends Engine
{
    public function available(): bool
    {
        return extension_loaded('imagick');
    }

    public function accepts(string $bytes): bool
    {
        $format = $this->format($bytes);

        return $format !== null && Imagick::queryFormats($format->value) !== [];
    }

    protected function size(string $bytes): array
    {
        return Rescue::from(ImagickException::class, function () use ($bytes): array {
            $image = $this->coder($bytes);
            $image->pingImageBlob($bytes);

            return [$image->getImageWidth(), $image->getImageHeight()];
        }, fn () => throw InvalidImage::unreadable());
    }

    protected function decode(string $bytes): string
    {
        return Rescue::from(ImagickException::class, function () use ($bytes): string {
            $image = $this->coder($bytes);
            $image->readImageBlob($bytes);
            $image->setFilename('');
            $image->setIteratorIndex(0);
            $image->setImageFormat('PNG32');

            return $image->getImageBlob();
        }, fn () => throw InvalidImage::unreadable());
    }

    protected function coder(string $bytes): Imagick
    {
        $image = new Imagick;
        $image->setFilename($this->format($bytes)?->value.':');

        return $image;
    }
}
