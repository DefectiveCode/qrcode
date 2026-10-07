<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder;

readonly class StructuredAppend
{
    public function __construct(
        public int $index,
        public int $size,
        public int $parity,
    ) {}
}
