<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Image;

use Throwable;
use Jcupitt\Vips\Image;
use DefectiveCode\QrCode\Shared\Rescue;
use Jcupitt\Vips\Exception as VipsException;

class VipsEngine extends Engine
{
    protected const string REFUSED = '/Svg|Pdf|Magick|Matrix|Csv/';

    public function available(): bool
    {
        return $this->format === null && Vips::loaded();
    }

    public function accepts(string $bytes): bool
    {
        if ($this->format($bytes) === null) {
            return false;
        }

        $loader = Rescue::from(VipsException::class, fn () => Image::findLoadBuffer($bytes));

        return $loader !== null && preg_match(self::REFUSED, $loader) === 0;
    }

    protected function size(string $bytes): array
    {
        return Rescue::from(VipsException::class, function () use ($bytes): array {
            $image = $this->image($bytes);

            return [$image->width, $image->height];
        }, fn (Throwable $thrown) => throw $this->failure($thrown));
    }

    protected function decode(string $bytes): string
    {
        return Rescue::from(VipsException::class, fn () => $this->image($bytes)->colourspace('srgb')->writeToBuffer('.png'), fn (Throwable $thrown) => throw $this->failure($thrown));
    }

    protected function shrink(string $bytes, array $size, int $longSide): Luma
    {
        return Rescue::from(VipsException::class, function () use ($bytes, $size, $longSide): Luma {
            $image = Image::thumbnail_buffer($bytes, $longSide, ['size' => 'down', 'no_rotate' => true, 'option_string' => 'fail_on=error']);
            $grey = ($image->hasAlpha() ? $image->flatten(['background' => [255, 255, 255]]) : $image)->colourspace('b-w')->extract_band(0)->cast('uchar');

            return new Luma(max(1, $grey->width), max(1, $grey->height), $grey->writeToMemory(), $size[0] / max(1, $grey->width), $size[1] / max(1, $grey->height));
        }, fn (Throwable $thrown) => throw $this->failure($thrown));
    }

    protected function image(string $bytes): Image
    {
        return Image::newFromBuffer($bytes, '', ['access' => 'sequential', 'fail_on' => 'error']);
    }
}
