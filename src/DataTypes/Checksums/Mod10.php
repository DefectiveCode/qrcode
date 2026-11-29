<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes\Checksums;

class Mod10
{
    public const array TABLE = [0, 9, 4, 6, 8, 2, 7, 1, 3, 5];

    public static function check(string $digits): int
    {
        return (10 - array_reduce(str_split($digits), fn (int $carry, string $digit) => self::TABLE[($carry + (int) $digit) % 10], 0)) % 10;
    }
}
