<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render\Backend;

use Jcupitt\Vips\Image;
use DefectiveCode\QrCode\Render\Canvas;
use DefectiveCode\QrCode\Render\Format;
use DefectiveCode\QrCode\Render\Formats\Png;
use DefectiveCode\QrCode\Render\Formats\Svg;
use DefectiveCode\QrCode\Exceptions\UnsupportedFormat;

class VipsBackend implements Backend
{
    public function supports(Format $format): bool
    {
        return $format instanceof Png;
    }

    public function draw(Canvas $canvas, Format $format): string
    {
        if (! $this->supports($format)) {
            throw UnsupportedFormat::on($this, $format);
        }

        return Image::newFromBuffer((new SvgBackend)->draw($canvas, new Svg))->writeToBuffer('.png');
    }
}
