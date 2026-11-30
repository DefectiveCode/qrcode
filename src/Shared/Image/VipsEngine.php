<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Image;

use Jcupitt\Vips\Image;
use DefectiveCode\QrCode\Shared\Rescue;
use Jcupitt\Vips\Exception as VipsException;
use DefectiveCode\QrCode\Exceptions\InvalidImage;

class VipsEngine extends Engine
{
    protected const string REFUSED = '/Svg|Pdf|Magick|Matrix|Csv/';

    public function available(): bool
    {
        return $this->format === null && Vips::available();
    }

    public function accepts(string $bytes): bool
    {
        $loader = Rescue::from(VipsException::class, fn () => Image::findLoadBuffer($bytes));

        return $loader !== null && preg_match(self::REFUSED, $loader) === 0;
    }

    protected function size(string $bytes): array
    {
        return Rescue::from(VipsException::class, function () use ($bytes): array {
            $image = $this->image($bytes);

            return [$image->width, $image->height];
        }, fn () => throw InvalidImage::unreadable());
    }

    protected function decode(string $bytes): string
    {
        return Rescue::from(VipsException::class, fn () => $this->image($bytes)->colourspace('srgb')->writeToBuffer('.png'), fn () => throw InvalidImage::unreadable());
    }

    protected function image(string $bytes): Image
    {
        return Image::newFromBuffer($bytes, '', ['access' => 'sequential', 'fail_on' => 'error']);
    }
}
