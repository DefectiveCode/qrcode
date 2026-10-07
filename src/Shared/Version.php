<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared;

use DefectiveCode\QrCode\Encoder\Php\Segment;
use DefectiveCode\QrCode\Encoder\EncodeOptions;

class Version
{
    protected const array ECC_CODEWORDS_PER_BLOCK = [
        [7, 10, 15, 20, 26, 18, 20, 24, 30, 18, 20, 24, 26, 30, 22, 24, 28, 30, 28, 28, 28, 28, 30, 30, 26, 28, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30],
        [10, 16, 26, 18, 24, 16, 18, 22, 22, 26, 30, 22, 22, 24, 24, 28, 28, 26, 26, 26, 26, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28],
        [13, 22, 18, 26, 18, 24, 18, 22, 20, 24, 28, 26, 24, 20, 30, 24, 28, 28, 26, 30, 28, 30, 30, 30, 30, 28, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30],
        [17, 28, 22, 16, 22, 28, 26, 26, 24, 28, 24, 28, 22, 24, 24, 30, 28, 28, 26, 28, 30, 24, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30],
    ];

    protected const array ERROR_CORRECTION_BLOCKS = [
        [1, 1, 1, 1, 1, 2, 2, 2, 2, 4, 4, 4, 4, 4, 6, 6, 6, 6, 7, 8, 8, 9, 9, 10, 12, 12, 12, 13, 14, 15, 16, 17, 18, 19, 19, 20, 21, 22, 24, 25],
        [1, 1, 1, 2, 2, 4, 4, 4, 5, 5, 5, 8, 9, 9, 10, 10, 11, 13, 14, 16, 17, 17, 18, 20, 21, 23, 25, 26, 28, 29, 31, 33, 35, 37, 38, 40, 43, 45, 47, 49],
        [1, 1, 2, 2, 4, 4, 6, 6, 8, 8, 8, 10, 12, 16, 12, 17, 16, 18, 21, 20, 23, 23, 25, 27, 29, 34, 34, 35, 38, 40, 43, 45, 48, 51, 53, 56, 59, 62, 65, 68],
        [1, 1, 2, 4, 4, 4, 5, 6, 8, 8, 11, 11, 16, 16, 18, 16, 19, 21, 25, 25, 25, 34, 30, 32, 35, 37, 40, 42, 45, 48, 51, 54, 57, 60, 63, 66, 70, 74, 77, 81],
    ];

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

    public static function dataCodewords(int $version, ErrorCorrection $errorCorrection): int
    {
        return intdiv(self::rawDataModules($version), 8) - self::eccCodewordsPerBlock($version, $errorCorrection) * self::errorCorrectionBlocks($version, $errorCorrection);
    }

    public static function rawDataModules(int $version): int
    {
        $alignments = intdiv($version, 7) + 2;

        return (16 * $version + 128) * $version + 64
            - ($version >= 2 ? (25 * $alignments - 10) * $alignments - 55 : 0)
            - ($version >= 7 ? 36 : 0);
    }

    public static function eccCodewordsPerBlock(int $version, ErrorCorrection $errorCorrection): int
    {
        return self::ECC_CODEWORDS_PER_BLOCK[$errorCorrection->value][$version - 1];
    }

    public static function errorCorrectionBlocks(int $version, ErrorCorrection $errorCorrection): int
    {
        return self::ERROR_CORRECTION_BLOCKS[$errorCorrection->value][$version - 1];
    }

    /**
     * @param  list<Segment>  $segments
     */
    protected static function fits(array $segments, int $version, ErrorCorrection $errorCorrection): bool
    {
        return collect($segments)->every(fn (Segment $segment) => $segment->fits($version))
            && collect($segments)->sum(fn (Segment $segment) => $segment->length($version)) <= self::dataCodewords($version, $errorCorrection) * 8;
    }
}
