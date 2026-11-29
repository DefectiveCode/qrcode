<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes\Checksums;

class Keccak
{
    public const int RATE = 136;

    public const array ROTATIONS = [0, 1, 62, 28, 27, 36, 44, 6, 55, 20, 3, 10, 43, 25, 39, 41, 45, 15, 21, 8, 18, 2, 61, 56, 14];

    public const array ROUNDS = [
        '0000000000000001', '0000000000008082', '800000000000808A', '8000000080008000', '000000000000808B', '0000000080000001',
        '8000000080008081', '8000000000008009', '000000000000008A', '0000000000000088', '0000000080008009', '000000008000000A',
        '000000008000808B', '800000000000008B', '8000000000008089', '8000000000008003', '8000000000008002', '8000000000000080',
        '000000000000800A', '800000008000000A', '8000000080008081', '8000000000008080', '0000000080000001', '8000000080008008',
    ];

    public static function hash256(string $bytes): string
    {
        $length = self::RATE - strlen($bytes) % self::RATE;
        $padded = $bytes.($length === 1 ? "\x81" : "\x01".str_repeat("\0", $length - 2)."\x80");

        $state = array_reduce(str_split($padded, self::RATE), fn (array $state, string $block) => static::permute(array_map(
            fn (int $lane, int $index) => $lane ^ static::lane(substr($block, $index * 8, 8)),
            $state,
            array_keys($state),
        )), array_fill(0, 25, 0));

        return implode(array_map(fn (int $lane) => pack('P', $lane), array_slice($state, 0, 4)));
    }

    /**
     * @param  list<int>  $state
     * @return list<int>
     */
    protected static function permute(array $state): array
    {
        return array_reduce(self::ROUNDS, fn (array $state, string $constant) => static::round($state, static::constant($constant)), $state);
    }

    /**
     * @param  list<int>  $state
     * @return list<int>
     */
    protected static function round(array $state, int $constant): array
    {
        $columns = array_map(fn (int $x) => $state[$x] ^ $state[$x + 5] ^ $state[$x + 10] ^ $state[$x + 15] ^ $state[$x + 20], range(0, 4));
        $theta = array_map(fn (int $lane, int $index) => $lane ^ $columns[($index + 4) % 5] ^ static::rotate($columns[($index + 1) % 5], 1), $state, array_keys($state));
        $pi = collect($theta)
            ->mapWithKeys(fn (int $lane, int $index) => [intdiv($index, 5) + 5 * ((2 * ($index % 5) + 3 * intdiv($index, 5)) % 5) => static::rotate($lane, self::ROTATIONS[$index])])
            ->sortKeys()
            ->values()
            ->all();
        $chi = array_map(fn (int $lane, int $index) => $lane ^ (~$pi[$index - $index % 5 + ($index + 1) % 5] & $pi[$index - $index % 5 + ($index + 2) % 5]), $pi, array_keys($pi));

        return [$chi[0] ^ $constant, ...array_slice($chi, 1)];
    }

    protected static function rotate(int $lane, int $bits): int
    {
        return $bits === 0 ? $lane : ($lane << $bits) | (($lane >> (64 - $bits)) & (PHP_INT_MAX >> (63 - $bits)));
    }

    protected static function lane(string $bytes): int
    {
        return array_reduce(array_reverse(str_split($bytes)), fn (int $lane, string $byte) => ($lane << 8) | ord($byte), 0);
    }

    protected static function constant(string $hex): int
    {
        return ((int) hexdec(substr($hex, 0, 8)) << 32) | (int) hexdec(substr($hex, 8));
    }
}
