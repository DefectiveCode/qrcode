<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

use DefectiveCode\QrCode\Matrix;

interface Renderer
{
    public function render(Matrix $matrix, Style $style): string;
}
