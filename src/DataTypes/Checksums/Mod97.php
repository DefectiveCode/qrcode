<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes\Checksums;

class Mod97
{
    public static function valid(string $iban): bool
    {
        return preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/D', $iban) === 1 && static::remainder(substr($iban, 4).substr($iban, 0, 4)) === 1;
    }

    public static function reference(string $reference): bool
    {
        return preg_match('/^RF\d{2}[A-Z0-9]{1,21}$/D', $reference) === 1 && static::remainder(substr($reference, 4).substr($reference, 0, 4)) === 1;
    }

    protected static function remainder(string $value): int
    {
        $digits = implode(array_map(fn (string $character) => ctype_digit($character) ? $character : (string) (ord($character) - 55), str_split($value)));

        return array_reduce(str_split($digits, 7), fn (int $carry, string $chunk) => (int) ($carry.$chunk) % 97, 0);
    }
}
