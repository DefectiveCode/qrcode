<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

readonly class EyeFill
{
    public function __construct(public ?Paint $frame = null, public ?Paint $ball = null) {}
}
