<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

interface Format
{
    public function name(): string;

    public function opaque(): bool;
}
