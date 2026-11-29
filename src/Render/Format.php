<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

interface Format
{
    public function name(): string;

    public function opaque(): bool;
}
