<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder;

use DefectiveCode\QrCode\Shared\Matrix;

interface Encoder
{
    public function encode(string $data, EncodeOptions $options): Matrix;
}
