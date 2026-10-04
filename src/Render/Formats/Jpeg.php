<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render\Formats;

use DefectiveCode\QrCode\Render\Format;
use DefectiveCode\QrCode\Render\Resolution;
use DefectiveCode\QrCode\Exceptions\InvalidFormat;

readonly class Jpeg implements Format, Resolution
{
    public function __construct(public int $quality = 90, public bool $progressive = false, public int $dpi = 72)
    {
        if (! ($quality >= 1 && $quality <= 100)) {
            throw InvalidFormat::for('quality', $quality, 1, 100);
        }

        if (! ($dpi >= 1 && $dpi <= 32766)) {
            throw InvalidFormat::for('dpi', $dpi, 1, 32766);
        }
    }

    public function name(): string
    {
        return 'jpeg';
    }

    public function opaque(): bool
    {
        return true;
    }
}
