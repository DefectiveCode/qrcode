<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder;

use DefectiveCode\QrCode\Shared\Mask;
use DefectiveCode\QrCode\DataTypes\DataType;
use DefectiveCode\QrCode\Shared\ErrorCorrection;

readonly class DecodedCode
{
    /**
     * @param  int<1, 40>  $version
     */
    public function __construct(
        public string $text,
        public string $bytes,
        public ?DataType $type,
        public ContentType $contentType,
        public bool $hasEci,
        public Corners $corners,
        public int $version,
        public ErrorCorrection $errorCorrection,
        public Mask $mask,
        public bool $inverted,
        public bool $mirrored,
        public int $rotation,
        public ?StructuredAppend $sequence,
    ) {}
}
