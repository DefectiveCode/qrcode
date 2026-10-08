<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Image;

use Imagick;
use ImagickPixel;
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

    protected function shrink(string $bytes, array $size, int $longSide): Luma
    {
        return Rescue::from(ImagickException::class, function () use ($bytes, $size, $longSide): Luma {
            [$width, $height] = $this->fitted($size, $longSide);
            $image = $this->coder($bytes);
            $image->setOption('jpeg:size', "{$width}x{$height}");
            $image->readImageBlob($bytes);
            $image->setIteratorIndex(0);
            $frame = $image->getImage();
            $frame->setFilename('');
            $frame->setImageBackgroundColor(new ImagickPixel('white'));
            $frame->setImageAlphaChannel(Imagick::ALPHACHANNEL_REMOVE);
            $frame->thumbnailImage($width, $height);
            $frame->transformImageColorspace(Imagick::COLORSPACE_GRAY);
            $frame->setImageDepth(8);
            $frame->setImageFormat('GRAY');

            return new Luma($width, $height, $frame->getImageBlob(), $size[0] / $width);
        }, fn () => throw InvalidImage::unreadable());
    }

    protected function coder(string $bytes): Imagick
    {
        $image = new Imagick;
        $image->setFilename($this->format($bytes)?->value.':');

        return $image;
    }
}
