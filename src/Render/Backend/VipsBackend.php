<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render\Backend;

use Jcupitt\Vips\Image;
use DefectiveCode\QrCode\Render\Color;
use DefectiveCode\QrCode\Render\Canvas;
use DefectiveCode\QrCode\Render\Format;
use DefectiveCode\QrCode\Render\Resolution;
use DefectiveCode\QrCode\Render\Formats\Gif;
use DefectiveCode\QrCode\Render\Formats\Png;
use DefectiveCode\QrCode\Render\Formats\Svg;
use Jcupitt\Vips\Exception as VipsException;
use DefectiveCode\QrCode\Render\Formats\Avif;
use DefectiveCode\QrCode\Render\Formats\Jpeg;
use DefectiveCode\QrCode\Render\Formats\Tiff;
use DefectiveCode\QrCode\Render\Formats\WebP;
use DefectiveCode\QrCode\Exceptions\UnsupportedFormat;

class VipsBackend implements Backend
{
    public function supports(Format $format): bool
    {
        try {
            return $this->draw(new Canvas(1, 1, Color::white(), []), $format) !== '';
        } catch (UnsupportedFormat) {
            return false;
        }
    }

    public function draw(Canvas $canvas, Format $format): string
    {
        $image = $this->resolution(Image::newFromBuffer((new SvgBackend)->draw($canvas, new Svg)), $format);

        try {
            return $image->writeToBuffer('.'.$format->name(), $this->options($format));
        } catch (VipsException) {
            throw UnsupportedFormat::on($this, $format);
        }
    }

    protected function resolution(Image $image, Format $format): Image
    {
        if (! $format instanceof Resolution) {
            return $image;
        }

        return $image->copy(['xres' => $format->dpi / 25.4, 'yres' => $format->dpi / 25.4]);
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
