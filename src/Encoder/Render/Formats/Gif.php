<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render\Formats;

use DefectiveCode\QrCode\Encoder\Render\Format;

readonly class Gif implements Format
{
    public function __construct(public bool $dither = false) {}

    public function name(): string
    {
        return 'gif';
    }

    public function opaque(): bool
    {
        return true;
    }
}
