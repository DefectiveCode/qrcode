<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render\Backend;

use DefectiveCode\QrCode\Render\Canvas;
use DefectiveCode\QrCode\Render\Format;

interface Backend
{
    public function supports(Format $format): bool;

    public function draw(Canvas $canvas, Format $format): string;
}
