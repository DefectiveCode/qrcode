<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render\Formats;

use DefectiveCode\QrCode\Render\Format;

readonly class Bmp implements Format
{
    public function name(): string
    {
        return 'bmp';
    }

    public function opaque(): bool
    {
        return true;
    }
}
