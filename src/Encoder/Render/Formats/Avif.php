<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render\Formats;

use DefectiveCode\QrCode\Encoder\Render\Format;
use DefectiveCode\QrCode\Exceptions\InvalidFormat;

readonly class Avif implements Format
{
    public function __construct(public int $quality = 80, public int $effort = 4)
    {
        if (! ($quality >= 1 && $quality <= 100)) {
            throw InvalidFormat::for('quality', $quality, 1, 100);
        }

        if (! ($effort >= 0 && $effort <= 9)) {
            throw InvalidFormat::for('effort', $effort, 0, 9);
        }
    }

    public function name(): string
    {
        return 'avif';
    }

    public function opaque(): bool
    {
        return false;
    }
}
