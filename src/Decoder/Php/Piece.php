<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder\Php;

use DefectiveCode\QrCode\Shared\Mode;
use DefectiveCode\QrCode\Decoder\StructuredAppend;

readonly class Piece
{
    public function __construct(
        public ?Mode $mode = null,
        public string $bytes = '',
        public ?int $eci = null,
        public bool $gs1 = false,
        public ?StructuredAppend $sequence = null,
    ) {}
}
