<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

use DefectiveCode\QrCode\Matrix;
use DefectiveCode\QrCode\Render\Backend\Backend;

readonly class ImageRenderer implements Renderer
{
    public function __construct(protected Backend $backend, protected Format $format) {}

    public function render(Matrix $matrix, Style $style): string
    {
        $canvas = (new Composer)->compose($matrix, $style);

        return $this->backend->draw($this->format->opaque() ? $canvas->opaque() : $canvas, $this->format);
    }
}
