<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Shared\Matrix;
use DefectiveCode\QrCode\Encoder\Render\Backend\Backend;

readonly class ImageRenderer implements Renderer
{
    public function __construct(protected Backend $backend, protected Format $format) {}

    public function render(Matrix $matrix, Style $style): string
    {
        $canvas = (new Composer)->compose($matrix, $style);

        return Signature::stamp($this->backend->draw($this->format->opaque() ? $canvas->opaque() : $canvas, $this->format), $this->format);
    }
}
