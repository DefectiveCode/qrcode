<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Php;

use DefectiveCode\QrCode\Shared\Matrix;
use DefectiveCode\QrCode\Encoder\Encoder;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Exceptions\DataTooLong;

class PhpEncoder implements Encoder
{
    protected const int MAX_LENGTH = 7089;

    public function encode(string $data, EncodeOptions $options): Matrix
    {
        if (strlen($data) > self::MAX_LENGTH) {
            throw DataTooLong::for($data, $options);
        }

        $segments = Segment::for($data, $options);
        $version = Capacity::smallestFitting($segments, $options) ?? throw DataTooLong::for($data, $options);
        $errorCorrection = Capacity::boosted($segments, $version, $options);
        $placed = Placement::place(Codestream::for($segments, $version, $errorCorrection), $version);
        $mask = $options->mask ?? MaskPenalty::best($placed, $version, $errorCorrection);

        return new Matrix($version, $errorCorrection, $mask, Placement::draw($placed, $version, $errorCorrection, $mask));
    }
}
