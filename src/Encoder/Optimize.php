<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder;

enum Optimize: string
{
    case Size = 'size';
    case Speed = 'speed';
}
