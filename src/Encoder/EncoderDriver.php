<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder;

enum EncoderDriver: string
{
    case Auto = 'auto';
    case Php = 'php';
    case Native = 'native';
}
