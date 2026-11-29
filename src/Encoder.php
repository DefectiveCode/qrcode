<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode;

interface Encoder
{
    public function encode(string $data, EncodeOptions $options): Matrix;
}
