<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render\Backend;

use DefectiveCode\QrCode\Encoder\Render\Canvas;
use DefectiveCode\QrCode\Encoder\Render\Format;

interface Backend
{
    public function supports(Format $format): bool;

    public function draw(Canvas $canvas, Format $format): string;
}
