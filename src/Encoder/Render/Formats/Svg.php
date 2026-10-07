<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render\Formats;

use DefectiveCode\QrCode\Encoder\Render\Format;

readonly class Svg implements Format
{
    public function name(): string
    {
        return 'svg';
    }

    public function opaque(): bool
    {
        return false;
    }
}
