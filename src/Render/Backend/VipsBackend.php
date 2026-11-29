<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render\Backend;

use Jcupitt\Vips\Image;
use DefectiveCode\QrCode\Render\Canvas;

class VipsBackend implements Backend
{
    public function draw(Canvas $canvas): string
    {
        return Image::newFromBuffer((new SvgBackend)->draw($canvas))->writeToBuffer('.png');
    }
}
