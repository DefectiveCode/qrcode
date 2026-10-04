<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Php;

use DefectiveCode\QrCode\Matrix;
use DefectiveCode\QrCode\Encoder;
use DefectiveCode\QrCode\EncodeOptions;
use DefectiveCode\QrCode\Exceptions\DataTooLong;

class PhpEncoder implements Encoder
{
    public function encode(string $data, EncodeOptions $options): Matrix
    {
        if (strlen($data) > 7089) {
            throw DataTooLong::for($data, $options);
        }

        $segments = Segment::for($data, $options);
        $version = Version::smallestFitting($segments, $options) ?? throw DataTooLong::for($data, $options);
        $errorCorrection = Version::boosted($segments, $version, $options);
        $placed = Symbol::place(Codewords::for($segments, $version, $errorCorrection), $version);
        $mask = $options->mask ?? MaskPenalty::best($placed, $version, $errorCorrection);

        return new Matrix($version, $errorCorrection, $mask, Symbol::draw($placed, $version, $errorCorrection, $mask));
    }
}
