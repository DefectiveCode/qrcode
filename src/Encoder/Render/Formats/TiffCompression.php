<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render\Formats;

enum TiffCompression: string
{
    case Deflate = 'deflate';
    case Lzw = 'lzw';
    case None = 'none';
}
