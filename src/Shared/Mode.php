<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared;

enum Mode: int
{
    case Auto = 0;
    case Numeric = 1;
    case Alphanumeric = 2;
    case Byte = 3;
    case Kanji = 4;

    public function countBits(int $version): int
    {
        return (match ($this) {
            self::Numeric => [10, 12, 14],
            self::Alphanumeric => [9, 11, 13],
            self::Byte => [8, 16, 16],
            self::Kanji => [8, 10, 12],
            self::Auto => [0, 0, 0],
        })[match (true) {
            $version <= 9 => 0,
            $version <= 26 => 1,
            default => 2,
        }];
    }
}
