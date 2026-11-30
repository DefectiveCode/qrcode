<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Image;

use Imagick;
use Throwable;
use ImagickPixel;
use ImagickException;
use DefectiveCode\QrCode\Shared\Rescue;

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
        }, fn (Throwable $thrown) => throw $this->failure($thrown));
    }

    protected function decode(string $bytes): string
    {
        return Rescue::from(ImagickException::class, function () use ($bytes): string {
            $image = $this->coder($bytes);
            $image->readImageBlob($bytes);
            $image->setFilename('');
            $image->setImageFormat('PNG32');

            return $image->getImageBlob();
        }, fn (Throwable $thrown) => throw $this->failure($thrown));
    }

    protected function shrink(string $bytes, array $size, int $longSide): Luma
    {
        return Rescue::from(ImagickException::class, function () use ($bytes, $size, $longSide): Luma {
            [$width, $height] = $this->fitted($size, $longSide);
            $image = $this->coder($bytes);
            $image->setOption('jpeg:size', "{$width}x{$height}");
            $image->readImageBlob($bytes);
            $image->setFilename('');
            $image->setImageBackgroundColor(new ImagickPixel('white'));
            $image->setImageAlphaChannel(Imagick::ALPHACHANNEL_REMOVE);
            $image->thumbnailImage($width, $height);
            $image->transformImageColorspace(Imagick::COLORSPACE_GRAY);
            $image->setImageDepth(8);
            $image->setImageFormat('GRAY');

            return new Luma($width, $height, $image->getImageBlob(), $size[0] / $width, $size[1] / $height);
        }, fn (Throwable $thrown) => throw $this->failure($thrown));
    }

    protected function coder(string $bytes): Imagick
    {
        $image = new Imagick;
        $image->setFilename("{$this->format($bytes)?->value}:[0]");

        return $image;
    }
}
