<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render\Formats;

use DefectiveCode\QrCode\Render\Format;
use DefectiveCode\QrCode\Render\Resolution;
use DefectiveCode\QrCode\Exceptions\InvalidFormat;

readonly class Tiff implements Format, Resolution
{
    public function __construct(public TiffCompression $compression = TiffCompression::Deflate, public int $dpi = 72)
    {
        if (! ($dpi >= 1 && $dpi <= 32766)) {
            throw InvalidFormat::for('dpi', $dpi, 1, 32766);
        }
    }

    public function name(): string
    {
        return 'tiff';
    }

    public function opaque(): bool
    {
        return false;
    }
}
