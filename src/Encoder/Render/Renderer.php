<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Shared\Matrix;

interface Renderer
{
    public function render(Matrix $matrix, Style $style): string;
}
