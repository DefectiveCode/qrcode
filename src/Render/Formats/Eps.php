<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render\Formats;

use DefectiveCode\QrCode\Render\Format;

readonly class Eps implements Format
{
    public function name(): string
    {
        return 'eps';
    }

    public function opaque(): bool
    {
        return true;
    }
}
