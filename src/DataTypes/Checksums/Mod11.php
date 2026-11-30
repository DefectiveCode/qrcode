<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes\Checksums;

class Mod11
{
    public static function valid(string $number, int $highest): bool
    {
        return collect([strlen($number) - 2, strlen($number) - 1])->every(function (int $position) use ($number, $highest): bool {
            $remainder = collect(str_split(strrev(substr($number, 0, $position))))
                ->reduce(fn (int $sum, string $character, int $index) => $sum + (ord($character) - 48) * (2 + $index % ($highest - 1)), 0) % 11;

            return $number[$position] === (string) ($remainder < 2 ? 0 : 11 - $remainder);
        });
    }
}
