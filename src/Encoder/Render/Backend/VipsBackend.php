<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render\Backend;

use Throwable;
use Jcupitt\Vips\Image;
use DefectiveCode\QrCode\Shared\Rescue;
use DefectiveCode\QrCode\Shared\Image\Vips;
use Jcupitt\Vips\Exception as VipsException;
use DefectiveCode\QrCode\Encoder\Render\Color;
use DefectiveCode\QrCode\Encoder\Render\Canvas;
use DefectiveCode\QrCode\Encoder\Render\Format;
use DefectiveCode\QrCode\Encoder\Render\Signature;
use DefectiveCode\QrCode\Encoder\Render\Resolution;
use DefectiveCode\QrCode\Encoder\Render\Formats\Gif;
use DefectiveCode\QrCode\Encoder\Render\Formats\Png;
use DefectiveCode\QrCode\Encoder\Render\Formats\Svg;
use DefectiveCode\QrCode\Encoder\Render\Formats\Avif;
use DefectiveCode\QrCode\Encoder\Render\Formats\Jpeg;
use DefectiveCode\QrCode\Encoder\Render\Formats\Tiff;
use DefectiveCode\QrCode\Encoder\Render\Formats\WebP;
use DefectiveCode\QrCode\Exceptions\UnsupportedFormat;

class VipsBackend implements Backend
{
    public function supports(Format $format): bool
    {
        return Vips::available()
            && Rescue::from(UnsupportedFormat::class, fn () => $this->draw(new Canvas(1, 1, Color::white(), []), $format) !== '', false);
    }

    public function draw(Canvas $canvas, Format $format): string
    {
        $image = $this->signed($this->resolution(Image::newFromBuffer((new SvgBackend)->draw($canvas, new Svg)), $format), $format);

        return Rescue::from(VipsException::class, fn () => $image->writeToBuffer('.'.$format->name(), $this->options($format)), fn (Throwable $thrown) => throw UnsupportedFormat::on($this, $format, $thrown));
    }

    protected function resolution(Image $image, Format $format): Image
    {
        if (! $format instanceof Resolution) {
            return $image;
        }

        return $image->copy(['xres' => $format->dpi / 25.4, 'yres' => $format->dpi / 25.4]);
    }

    protected function signed(Image $image, Format $format): Image
    {
        $field = match (true) {
            $format instanceof WebP, $format instanceof Avif => 'exif-ifd0-Software',
            $format instanceof Tiff => 'image-description',
            default => null,
        };

        if ($field === null) {
            return $image;
        }

        $copy = $image->copy();
        $copy->set($field, Signature::TAG);

        return $copy;
    }

    /**
     * @return array<string, bool|float|int|string>
     */
    protected function options(Format $format): array
    {
        return match (true) {
            $format instanceof Png => ['compression' => $format->compression],
            $format instanceof Jpeg => ['Q' => $format->quality, 'interlace' => $format->progressive],
            $format instanceof WebP => $format->quality === null ? ['lossless' => true] : ['Q' => $format->quality],
            $format instanceof Avif => ['compression' => 'av1', 'Q' => $format->quality, 'effort' => $format->effort],
            $format instanceof Gif => ['dither' => $format->dither ? 1.0 : 0.0],
            $format instanceof Tiff => ['compression' => $format->compression->value],
            default => throw UnsupportedFormat::on($this, $format),
        };
    }
}
