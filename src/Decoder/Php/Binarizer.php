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
        $blocks = array_map(fn (array $band) => array_map(fn (string ...$segments) => self::block(implode($segments)), ...array_map(fn (string $row) => str_split($row, 8), $band)), array_chunk($rows, 8));
        $thresholds = self::smooth(array_reduce($blocks, self::band(...), []));
        $bytes = self::$bytes = self::$bytes ?: implode(range("\x00", "\xFF"));

        return new BitImage($luma->width, $luma->height, implode(array_map(
            fn (string $row, int $y) => implode(array_map(fn (string $segment, int $threshold) => strtr($segment, $bytes, self::table($threshold)), str_split($row, 8), $thresholds[$y >> 3])),
            $rows,
            array_keys($rows),
        )), $luma->scale);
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
     * @param  list<list<array{int, bool}>>  $points
     * @param  list<array{int, int, int, int}>  $row
     * @return list<list<array{int, bool}>>
     */
    protected static function band(array $points, array $row): array
    {
        return [...$points, self::points($row, $points === [] ? null : $points[count($points) - 1])];
    }

    /**
     * @param  list<array{int, int, int, int}>  $row
     * @param  list<array{int, bool}>|null  $above
     * @return list<array{int, bool}>
     */
    protected static function points(array $row, ?array $above): array
    {
        return array_reduce(array_keys($row), fn (array $points, int $x) => self::point($row[$x], $points, $above, $x), []);
    }

    /**
     * @param  array{int, int, int, int}  $block
     * @param  list<array{int, bool}>  $points
     * @param  list<array{int, bool}>|null  $above
     * @return list<array{int, bool}>
     */
    protected static function point(array $block, array $points, ?array $above, int $x): array
    {
        [$min, $max, $sum, $count] = $block;
        $neighbours = $above !== null && $x > 0 ? intdiv($above[$x][0] + 2 * $points[$x - 1][0] + $above[$x - 1][0], 4) : null;

        return [...$points, match (true) {
            $max - $min > self::RANGE => [intdiv($sum, $count), true],
            $neighbours !== null && $min < $neighbours => [$neighbours, false],
            default => [intdiv($min, 2), false],
        }];
    }

    /**
     * @param  list<list<array{int, bool}>>  $points
     * @return list<list<int>>
     */
    protected static function smooth(array $points): array
    {
        $rows = count($points);
        $columns = count($points[0]);

        return array_map(fn (int $y) => array_map(function (int $x) use ($points, $y, $rows, $columns): int {
            $window = array_merge(...array_map(fn (array $row) => array_slice($row, self::window($x, $columns), 5), array_slice($points, self::window($y, $rows), 5)));
            $known = array_filter($window, fn (array $point) => $point[1]);
            $values = array_column($known === [] ? $window : $known, 0);

            return intdiv(array_sum($values), count($values));
        }, array_keys($points[0])), array_keys($points));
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
