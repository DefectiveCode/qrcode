<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Php;

use DefectiveCode\QrCode\Shared\Version;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Shared\ErrorCorrection;

class Capacity
{
    /**
     * @return list<array{int<1, 40>, int<1, 40>}>
     */
    public static function classes(?int $version): array
    {
        /** @var list<array{int<1, 40>, int<1, 40>}> */
        return collect([[1, 9], [10, 26], [27, 40]])
            ->map(fn (array $class) => [max($class[0], $version ?? 1), min($class[1], $version ?? 40)])
            ->filter(fn (array $range) => $range[0] <= $range[1])
            ->values()
            ->all();
    }

    /**
     * @param  list<Segment>  $segments
     * @param  array{int, int}  $range
     * @return int<1, 40>|null
     */
    public static function smallestFitting(array $segments, array $range, ErrorCorrection $errorCorrection): ?int
    {
        /** @var int<1, 40>|null */
        return collect(range($range[0], $range[1]))
            ->first(fn (int $version) => self::fits($segments, $version, $errorCorrection));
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
