<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

readonly class Module
{
    public function __construct(public int $x, public int $y) {}
}
