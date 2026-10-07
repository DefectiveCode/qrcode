<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render\Formats;

use DefectiveCode\QrCode\Encoder\Render\Format;
use DefectiveCode\QrCode\Exceptions\InvalidFormat;

readonly class WebP implements Format
{
    public function __construct(public ?int $quality = null)
    {
        if (! ($quality === null || ($quality >= 1 && $quality <= 100))) {
            throw InvalidFormat::for('quality', $quality, 1, 100);
        }
    }

    public function name(): string
    {
        return 'webp';
    }

    public function opaque(): bool
    {
        return false;
    }
}
