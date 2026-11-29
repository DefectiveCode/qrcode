<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render\Formats;

use DefectiveCode\QrCode\Encoder\Render\Format;
use DefectiveCode\QrCode\Exceptions\InvalidFormat;
use DefectiveCode\QrCode\Encoder\Render\Resolution;

readonly class Png implements Format, Resolution
{
    public function __construct(public int $compression = 6, public int $dpi = 72)
    {
        if (! ($compression >= 0 && $compression <= 9)) {
            throw InvalidFormat::for('compression', $compression, 0, 9);
        }

        if (! ($dpi >= 1 && $dpi <= 32766)) {
            throw InvalidFormat::for('dpi', $dpi, 1, 32766);
        }
    }

    public function name(): string
    {
        return 'png';
    }

    public function opaque(): bool
    {
        return false;
    }
}
