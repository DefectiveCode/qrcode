<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared;

class Codewords
{
    public static function total(int $version): int
    {
        return intdiv(Version::rawDataModules($version), 8);
    }

    public static function block(int $codeword, int $version, ErrorCorrection $errorCorrection): int
    {
        $count = Version::errorCorrectionBlocks($version, $errorCorrection);
        $data = Version::dataCodewords($version, $errorCorrection);

        return match (true) {
            $codeword >= $data => ($codeword - $data) % $count,
            $codeword >= $data - self::total($version) % $count => $codeword - $data + $count,
            default => $codeword % $count,
        };
    }

    public static function correctable(int $version, ErrorCorrection $errorCorrection): int
    {
        $protection = match ([$version, $errorCorrection]) {
            [1, ErrorCorrection::Low] => 3,
            [1, ErrorCorrection::Medium], [2, ErrorCorrection::Low] => 2,
            [1, ErrorCorrection::Quartile], [1, ErrorCorrection::High], [3, ErrorCorrection::Low] => 1,
            default => 0,
        };

        return intdiv(Version::eccCodewordsPerBlock($version, $errorCorrection) - $protection, 2);
    }
}
