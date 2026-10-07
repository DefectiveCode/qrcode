<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder;

enum EncodeStatus: int
{
    case Ok = 0;
    case DataTooLong = 1;
    case InvalidOptions = 2;
    case InvalidData = 3;
}
