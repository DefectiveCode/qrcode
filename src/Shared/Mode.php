<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared;

enum Mode: int
{
    case Auto = 0;
    case Numeric = 1;
    case Alphanumeric = 2;
    case Byte = 3;
    case Kanji = 4;
}
