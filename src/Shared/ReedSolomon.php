<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared;

class ReedSolomon
{
    /** @var array<int, int> */
    protected static array $exp = [];

    /** @var array<int, int>|null */
    protected static ?array $log = null;

    /**
     * @return list<int>
     */
    public static function divisor(int $degree): array
    {
        return array_reduce(
            range(0, $degree - 1),
            fn (array $divisor, int $power) => self::multiplyByRoot($divisor, self::exp($power)),
            [...array_fill(0, $degree - 1, 0), 1],
        );
    }

    /**
     * @param  list<int>  $data
     * @param  list<int>  $divisor
     * @return list<int>
     */
    public static function remainder(array $data, array $divisor): array
    {
        return array_reduce(
            $data,
            fn (array $remainder, int $byte) => self::divide($remainder, $divisor, $byte ^ $remainder[0]),
            array_fill(0, count($divisor), 0),
        );
    }

    /**
     * @param  list<int>  $divisor
     * @return list<int>
     */
    protected static function multiplyByRoot(array $divisor, int $root): array
    {
        return array_map(fn (int $index) => self::multiply($divisor[$index], $root) ^ ($divisor[$index + 1] ?? 0), array_keys($divisor));
    }

    /**
     * @param  list<int>  $remainder
     * @param  list<int>  $divisor
     * @return list<int>
     */
    protected static function divide(array $remainder, array $divisor, int $factor): array
    {
        return array_map(fn (int $coefficient, int $term) => $term ^ self::multiply($coefficient, $factor), $divisor, [...array_slice($remainder, 1), 0]);
    }

    protected static function multiply(int $x, int $y): int
    {
        return $x === 0 || $y === 0 ? 0 : self::exp((self::log($x) + self::log($y)) % 255);
    }

    protected static function exp(int $power): int
    {
        return self::$exp[$power] ??= $power === 0 ? 1 : self::double(self::exp($power - 1));
    }

    protected static function log(int $value): int
    {
        return (self::$log ??= array_flip(array_map(fn (int $power) => self::exp($power), range(0, 254))))[$value];
    }

    protected static function double(int $value): int
    {
        return ($value << 1) ^ ($value >= 0x80 ? 0x11D : 0);
    }
}
