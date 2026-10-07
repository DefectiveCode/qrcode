<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes\Checksums;

class Base58
{
    public const string BITCOIN = '123456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';

    public const array MONERO_BLOCKS = [0 => 0, 2 => 1, 3 => 2, 5 => 3, 6 => 4, 7 => 5, 9 => 6, 10 => 7, 11 => 8];

    public static function decode(string $encoded, string $alphabet = self::BITCOIN): ?string
    {
        $digits = array_map(fn (string $character) => strpos($alphabet, $character), str_split($encoded, 1));

        if (in_array(false, $digits, true)) {
            return null;
        }

        $number = array_reduce($digits, fn (array $number, int $digit) => static::multiply($number, $digit), []);

        return str_repeat("\0", strspn($encoded, $alphabet[0])).strrev(pack('C*', ...$number));
    }

    public static function check(string $encoded): ?string
    {
        $bytes = static::decode($encoded);

        if ($bytes === null || strlen($bytes) < 5) {
            return null;
        }

        $payload = substr($bytes, 0, -4);

        return substr(hash('sha256', hash('sha256', $payload, true), true), 0, 4) === substr($bytes, -4) ? $payload : null;
    }

    public static function version(string $encoded): ?int
    {
        $payload = static::check($encoded);

        return $payload === null ? null : ord($payload[0]);
    }

    public static function monero(string $encoded): ?string
    {
        $blocks = array_map(fn (string $block) => static::block($block), str_split($encoded, 11));

        return $encoded === '' || in_array(null, $blocks, true) ? null : implode($blocks);
    }

    protected static function block(string $block): ?string
    {
        $size = self::MONERO_BLOCKS[strlen($block)] ?? null;
        $bytes = $size === null ? null : static::decode(ltrim($block, '1'));

        return $bytes === null || strlen($bytes) > $size ? null : str_pad($bytes, $size, "\0", STR_PAD_LEFT);
    }

    /**
     * @param  list<int>  $number
     * @return list<int>
     */
    protected static function multiply(array $number, int $digit): array
    {
        /** @var array{list<int>, int} $product */
        $product = array_reduce($number, fn (array $state, int $byte) => [[...$state[0], ($byte * 58 + $state[1]) & 0xFF], ($byte * 58 + $state[1]) >> 8], [[], $digit]);

        return $product[1] === 0 ? $product[0] : [...$product[0], $product[1]];
    }
}
