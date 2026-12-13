<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder\Php;

use DefectiveCode\QrCode\Shared\Image\Luma;

class Binarizer
{
    protected const int RANGE = 24;

    protected static string $bytes = '';

    /** @var array<int, string> */
    protected static array $tables = [];

    public static function bits(Luma $luma): BitImage
    {
        $rows = str_split($luma->pixels, $luma->width);
        $thresholds = self::smooth(array_reduce(array_chunk($rows, 8), self::band(...), []));
        $bytes = self::$bytes = self::$bytes ?: implode(range("\x00", "\xFF"));

        return new BitImage($luma->width, $luma->height, implode(array_map(
            fn (string $row, int $y) => implode(array_map(fn (string $segment, int $threshold) => strtr($segment, $bytes, self::table($threshold)), str_split($row, 8), $thresholds[$y >> 3])),
            $rows,
            array_keys($rows),
        )), $luma->scale, $luma->scaleY);
    }

    /**
     * @return array{int, int, int, int}
     */
    protected static function block(string $pixels): array
    {
        /** @var non-empty-array<int, int> $values */
        $values = unpack('C*', $pixels);

        return [min($values), max($values), array_sum($values), count($values)];
    }

    /**
     * @param  list<string>  $points
     * @param  list<string>  $band
     * @return list<string>
     */
    protected static function band(array $points, array $band): array
    {
        $blocks = array_map(fn (string ...$segments) => self::block(implode($segments)), ...array_map(fn (string $row) => str_split($row, 8), $band));
        $points[] = self::points($blocks, $points === [] ? null : $points[count($points) - 1]);

        return $points;
    }

    /**
     * @param  list<array{int, int, int, int}>  $row
     */
    protected static function points(array $row, ?string $above): string
    {
        return array_reduce(array_keys($row), fn (string $points, int $x) => $points.self::point($row[$x], $points, $above, $x), '');
    }

    /**
     * @param  array{int, int, int, int}  $block
     */
    protected static function point(array $block, string $points, ?string $above, int $x): string
    {
        [$min, $max, $sum, $count] = $block;
        $neighbours = $above !== null && $x > 0 ? intdiv(ord($above[2 * $x]) + 2 * ord($points[2 * $x - 2]) + ord($above[2 * $x - 2]), 4) : null;

        return match (true) {
            $max - $min > self::RANGE => pack('C2', intdiv($sum, $count), 1),
            $neighbours !== null && $min < $neighbours => pack('C2', $neighbours, 0),
            default => pack('C2', intdiv($min, 2), 0),
        };
    }

    /**
     * @param  list<string>  $points
     * @return list<list<int>>
     */
    protected static function smooth(array $points): array
    {
        $rows = count($points);
        $columns = intdiv(strlen($points[0]), 2);

        return array_map(fn (int $y) => array_map(function (int $x) use ($points, $y, $rows, $columns): int {
            /** @var list<array{int, int}> $window */
            $window = array_chunk((array) unpack('C*', implode(array_map(fn (string $band) => substr($band, 2 * self::window($x, $columns), 10), array_slice($points, self::window($y, $rows), 5)))), 2);
            $known = array_filter($window, fn (array $point) => $point[1] === 1);
            $values = array_column($known === [] ? $window : $known, 0);

            return intdiv(array_sum($values), count($values));
        }, range(0, $columns - 1)), range(0, $rows - 1));
    }

    protected static function window(int $index, int $count): int
    {
        return max(0, min($index - 2, $count - 5));
    }

    protected static function table(int $threshold): string
    {
        return self::$tables[$threshold] ??= str_repeat("\x01", $threshold + 1).str_repeat("\x00", 255 - $threshold);
    }
}
