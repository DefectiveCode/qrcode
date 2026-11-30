<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes\Checksums;

class CashAddr
{
    public const array GENERATORS = [0x98F2BC8E61, 0x79B76D99E2, 0xF33E5FB3C4, 0xAE2EABE2A8, 0x1E4F43E470];

    public const array SIZES = [0 => 20, 3 => 32];

    public static function valid(string $prefix, string $payload): bool
    {
        if (! static::checksum($prefix, $payload)) {
            return false;
        }

        $bytes = (string) Bech32::regroup(array_map(fn (string $character) => (int) strpos(Bech32::CHARSET, $character), str_split(substr(strtolower($payload), 0, -8))));

        return $bytes !== '' && ord($bytes[0]) >> 3 <= 3 && (self::SIZES[ord($bytes[0]) & 7] ?? null) === strlen($bytes) - 1;
    }

    public static function checksum(string $prefix, string $payload): bool
    {
        $lower = strtolower($payload);

        if (($lower !== $payload && strtoupper($payload) !== $payload) || strlen($lower) < 8 || strspn($lower, Bech32::CHARSET) !== strlen($lower)) {
            return false;
        }

        $values = [
            ...array_map(fn (string $character) => ord($character) & 31, str_split($prefix)),
            0,
            ...array_map(fn (string $character) => (int) strpos(Bech32::CHARSET, $character), str_split($lower)),
        ];

        return static::polymod($values) === 0;
    }

    /**
     * @param  list<int>  $values
     */
    protected static function polymod(array $values): int
    {
        return array_reduce($values, fn (int $checksum, int $value) => array_reduce(
            array_keys(self::GENERATORS),
            fn (int $carry, int $index) => ((($checksum >> 35) >> $index) & 1) === 1 ? $carry ^ self::GENERATORS[$index] : $carry,
            (($checksum & 0x07FFFFFFFF) << 5) ^ $value,
        ), 1) ^ 1;
    }
}
