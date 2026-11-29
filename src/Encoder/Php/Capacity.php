<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Php;

use DefectiveCode\QrCode\Shared\Version;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Shared\ErrorCorrection;

class Capacity
{
    /**
     * @param  list<Segment>  $segments
     * @return int<1, 40>|null
     */
    public static function smallestFitting(array $segments, EncodeOptions $options): ?int
    {
        /** @var int<1, 40>|null */
        return collect(range($options->version ?? 1, $options->version ?? 40))
            ->first(fn (int $version) => self::fits($segments, $version, $options->errorCorrection));
    }

    /**
     * @param  list<Segment>  $segments
     */
    public static function boosted(array $segments, int $version, EncodeOptions $options): ErrorCorrection
    {
        return $options->boostErrorCorrection
            ? collect(ErrorCorrection::cases())->reverse()->first(fn (ErrorCorrection $level) => self::fits($segments, $version, $level), $options->errorCorrection)
            : $options->errorCorrection;
    }

    /**
     * @param  list<Segment>  $segments
     */
    protected static function fits(array $segments, int $version, ErrorCorrection $errorCorrection): bool
    {
        return collect($segments)->every(fn (Segment $segment) => $segment->fits($version))
            && collect($segments)->sum(fn (Segment $segment) => $segment->length($version)) <= Version::dataCodewords($version, $errorCorrection) * 8;
    }
}
