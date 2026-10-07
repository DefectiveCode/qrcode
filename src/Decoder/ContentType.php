<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder;

enum ContentType: int
{
    case Text = 0;
    case Binary = 1;
    case Mixed = 2;
    case Gs1 = 3;
    case Iso15434 = 4;
    case UnknownEci = 5;
}
