<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder;

enum DecoderDriver: string
{
    case Auto = 'auto';
    case Php = 'php';
    case Native = 'native';
}
