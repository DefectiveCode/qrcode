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
     * @param  list<int>  $block
     * @return list<int>|null
     */
    public static function correct(array $block, int $ecc, int $correctable): ?array
    {
        $syndromes = array_map(fn (int $power) => self::evaluate($block, self::exp($power)), range(0, $ecc - 1));

        if (max($syndromes) === 0) {
            return $block;
        }

        $locator = self::locator($syndromes);
        $positions = array_values(array_filter(array_keys($block), fn (int $index) => self::evaluate(array_reverse($locator), self::exp(255 - (count($block) - 1 - $index) % 255)) === 0));

        if (count($positions) !== count($locator) - 1 || count($positions) > $correctable) {
            return null;
        }

        return array_values(array_replace($block, array_combine($positions, array_map(fn (int $position) => $block[$position] ^ self::magnitude($syndromes, $locator, count($block) - 1 - $position), $positions))));
    }

    /**
     * @param  list<int>  $syndromes
     * @return list<int>
     */
    protected static function locator(array $syndromes): array
    {
        [$locator, , $length] = array_reduce(array_keys($syndromes), fn (array $state, int $step) => self::iterate($state, $syndromes, $step), [[1], [1], 0, 1, 1]);

        return array_slice(array_pad($locator, $length + 1, 0), 0, $length + 1);
    }

    /**
     * @param  array{list<int>, list<int>, int, int, int}  $state
     * @param  list<int>  $syndromes
     * @return array{list<int>, list<int>, int, int, int}
     */
    protected static function iterate(array $state, array $syndromes, int $step): array
    {
        [$current, $previous, $length, $shift, $scale] = $state;
        $discrepancy = array_reduce(range(0, $length), fn (int $sum, int $index) => $sum ^ self::multiply($current[$index] ?? 0, $syndromes[$step - $index] ?? 0), 0);
        $next = self::subtract($current, $previous, self::quotient($discrepancy, $scale), $shift);

        return match (true) {
            $discrepancy === 0 => [$current, $previous, $length, $shift + 1, $scale],
            2 * $length <= $step => [$next, $current, $step + 1 - $length, 1, $discrepancy],
            default => [$next, $previous, $length, $shift + 1, $scale],
        };
    }

    /**
     * @param  list<int>  $current
     * @param  list<int>  $previous
     * @return list<int>
     */
    protected static function subtract(array $current, array $previous, int $factor, int $shift): array
    {
        $shifted = [...array_fill(0, $shift, 0), ...array_map(fn (int $coefficient) => self::multiply($coefficient, $factor), $previous)];

        return array_map(fn (int $index) => ($current[$index] ?? 0) ^ ($shifted[$index] ?? 0), range(0, max(count($current), count($shifted)) - 1));
    }

    /**
     * @param  list<int>  $syndromes
     * @param  list<int>  $locator
     */
    protected static function magnitude(array $syndromes, array $locator, int $power): int
    {
        $evaluator = array_map(fn (int $degree) => array_reduce(range(0, $degree), fn (int $sum, int $index) => $sum ^ self::multiply($syndromes[$degree - $index], $locator[$index] ?? 0), 0), array_keys($syndromes));
        $derivative = array_map(fn (int $index) => $index % 2 === 0 ? ($locator[$index + 1] ?? 0) : 0, range(0, count($locator) - 2));
        $inverse = self::exp((255 - $power) % 255);

        return self::multiply(self::exp($power), self::quotient(self::evaluate(array_reverse($evaluator), $inverse), self::evaluate(array_reverse($derivative), $inverse)));
    }

    /**
     * @param  list<int>  $polynomial
     */
    protected static function evaluate(array $polynomial, int $x): int
    {
        return array_reduce($polynomial, fn (int $sum, int $coefficient) => self::multiply($sum, $x) ^ $coefficient, 0);
    }

    protected static function quotient(int $x, int $y): int
    {
        return $x === 0 ? 0 : self::exp((self::log($x) - self::log($y) + 255) % 255);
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
