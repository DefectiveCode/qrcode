<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Php;

use DefectiveCode\QrCode\Matrix;
use DefectiveCode\QrCode\Encoder;
use DefectiveCode\QrCode\EncodeOptions;
use DefectiveCode\QrCode\Exceptions\DataTooLong;
use DefectiveCode\QrCode\Exceptions\InvalidOptions;

class PhpEncoder implements Encoder
{
    public function encode(string $data, EncodeOptions $options): Matrix
    {
        if (! $this->valid($options)) {
            throw InvalidOptions::for($options);
        }

        $segments = Segment::for($data, $options);
        $version = Version::smallestFitting($segments, $options) ?? throw DataTooLong::for($data, $options);
        $errorCorrection = Version::boosted($segments, $version, $options);
        $placed = Symbol::place(Codewords::for($segments, $version, $errorCorrection), $version);
        $mask = $options->mask ?? MaskPenalty::best($placed, $version, $errorCorrection);

        return new Matrix($version, $errorCorrection, $mask, Symbol::draw($placed, $version, $errorCorrection, $mask));
    }

    protected function valid(EncodeOptions $options): bool
    {
        return ($options->version === null || ($options->version >= 1 && $options->version <= 40))
            && ($options->eci === null || ($options->eci >= 0 && $options->eci < 1_000_000));
    }
}
