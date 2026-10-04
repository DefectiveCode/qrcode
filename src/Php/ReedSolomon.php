<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Php;

class ReedSolomon
{
    /**
     * @return list<int>
     */
    public static function divisor(int $degree): array
    {
        return array_reduce(
            range(0, $degree - 1),
            fn (array $divisor, int $power) => self::multiplyByRoot($divisor, self::root($power)),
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

    protected static function root(int $power): int
    {
        return array_reduce(array_fill(0, $power, 0x02), fn (int $root, int $generator) => self::multiply($root, $generator), 1);
    }

    protected static function multiply(int $x, int $y): int
    {
        return array_reduce(range(7, 0), fn (int $product, int $bit) => ($product << 1 ^ ($product >> 7) * 0x11D) ^ ($y >> $bit & 1) * $x, 0);
    }
}
