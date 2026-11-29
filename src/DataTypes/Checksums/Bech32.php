<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes\Checksums;

class Bech32
{
    public const string CHARSET = 'qpzry9x8gf2tvdw0s3jn54khce6mua7l';

    public const array GENERATORS = [0x3B6A57B2, 0x26508E6D, 0x1EA119FA, 0x3D4233DD, 0x2A1462B3];

    public const array CONSTANTS = [1 => 'bech32', 0x2BC830A3 => 'bech32m'];

    /**
     * @return array{hrp: string, data: list<int>, variant: string}|null
     */
    public static function decode(string $encoded, bool $limit = true): ?array
    {
        $lower = strtolower($encoded);
        $separator = strrpos($lower, '1');

        if (preg_match('/^[\x21-\x7E]+$/D', $encoded) !== 1 || ($lower !== $encoded && strtoupper($encoded) !== $encoded) || ($limit && strlen($encoded) > 90)) {
            return null;
        }

        if ($separator === false || $separator < 1 || $separator + 7 > strlen($lower) || strspn($lower, self::CHARSET, $separator + 1) !== strlen($lower) - $separator - 1) {
            return null;
        }

        $hrp = substr($lower, 0, $separator);
        $values = array_map(fn (string $character) => (int) strpos(self::CHARSET, $character), str_split(substr($lower, $separator + 1)));
        $variant = self::CONSTANTS[static::polymod([...static::expand($hrp), ...$values])] ?? null;

        return $variant === null ? null : ['hrp' => $hrp, 'data' => array_slice($values, 0, -6), 'variant' => $variant];
    }

    /**
     * @return array{version: int, program: string}|null
     */
    public static function witness(string $hrp, string $address): ?array
    {
        $decoded = static::decode($address);

        if ($decoded === null || $decoded['hrp'] !== strtolower($hrp) || $decoded['data'] === [] || $decoded['data'][0] > 16) {
            return null;
        }

        $version = $decoded['data'][0];
        $program = static::regroup(array_slice($decoded['data'], 1));

        return match (true) {
            $program === null, strlen($program) < 2, strlen($program) > 40 => null,
            $version === 0 && (! in_array(strlen($program), [20, 32], true) || $decoded['variant'] !== 'bech32') => null,
            $version > 0 && $decoded['variant'] !== 'bech32m' => null,
            default => ['version' => $version, 'program' => $program],
        };
    }

    /**
     * @return list<int>
     */
    protected static function expand(string $hrp): array
    {
        $codes = array_map(ord(...), str_split($hrp));

        return [...array_map(fn (int $code) => $code >> 5, $codes), 0, ...array_map(fn (int $code) => $code & 31, $codes)];
    }

    /**
     * @param  list<int>  $values
     */
    protected static function polymod(array $values): int
    {
        return array_reduce($values, fn (int $checksum, int $value) => array_reduce(
            array_keys(self::GENERATORS),
            fn (int $carry, int $index) => ((($checksum >> 25) >> $index) & 1) === 1 ? $carry ^ self::GENERATORS[$index] : $carry,
            (($checksum & 0x1FFFFFF) << 5) ^ $value,
        ), 1);
    }

    /**
     * @param  list<int>  $values
     */
    protected static function regroup(array $values): ?string
    {
        $bits = implode(array_map(fn (int $value) => sprintf('%05b', $value), $values));
        $padding = strlen($bits) % 8;

        return $padding > 4 || trim(substr($bits, strlen($bits) - $padding), '0') !== '' ? null : pack('C*', ...array_map(fn (string $byte) => (int) bindec($byte), str_split(substr($bits, 0, strlen($bits) - $padding), 8)));
    }
}
