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

        /**
         * @var list<Segment> $segments
         * @var int<1, 40> $version
         */
        [$segments, $version] = collect(Capacity::classes($options->version))
            ->lazy()
            ->map(fn (array $range) => $this->fit($data, $options, $range))
            ->first(fn (?array $fit) => $fit !== null)
            ?? throw DataTooLong::for($data, $options);
        $errorCorrection = Capacity::boosted($segments, $version, $options);
        $placed = Placement::place(Codestream::for($segments, $version, $errorCorrection), $version);
        [$mask, $modules] = $options->mask === null
            ? MaskPenalty::best($placed, $version, $errorCorrection)
            : [$options->mask, Placement::draw($placed, $version, $errorCorrection, $options->mask)];

        return new Matrix($version, $errorCorrection, $mask, $modules);
    }

    /**
     * @param  array{int, int}  $range
     * @return array{list<Segment>, int<1, 40>}|null
     */
    protected function fit(string $data, EncodeOptions $options, array $range): ?array
    {
        $segments = Segment::for($data, $options, $range[0]);
        $version = Capacity::smallestFitting($segments, $range, $options->errorCorrection);

        return $version === null ? null : [$segments, $version];
    }
}
