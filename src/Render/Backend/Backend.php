<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render\Backend;

use DefectiveCode\QrCode\Render\Canvas;

interface Backend
{
    public function draw(Canvas $canvas): string;
}
