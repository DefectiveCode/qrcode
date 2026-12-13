<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder\Native;

enum DecodeStatus: int
{
    case Ok = 0;
    case InvalidImage = 1;
    case BufferTooSmall = 2;
    case Unsupported = 3;
    case TooLarge = 4;
}
