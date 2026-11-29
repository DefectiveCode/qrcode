<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

use DefectiveCode\QrCode\Matrix;
use DefectiveCode\QrCode\Render\Backend\Backend;

readonly class ImageRenderer implements Renderer
{
    public function __construct(protected Backend $backend) {}

    public function render(Matrix $matrix, Style $style): string
    {
        return $this->backend->draw((new Composer)->compose($matrix, $style));
    }
}
