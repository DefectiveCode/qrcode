<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder\Php;

use Closure;

class Alignment
{
    protected const array ALLOWANCES = [4, 8, 16];

    /**
     * @param  Closure(array{float, float}): bool  $verified
     * @param  list<int>  $allowances
     * @return array{float, float}|null
     */
    public static function near(BitImage $image, float $x, float $y, float $module, Closure $verified, array $allowances = self::ALLOWANCES): ?array
    {
        return collect($allowances)->lazy()->map(fn (int $allowance) => self::within($image, $x, $y, $module, (int) ceil($allowance * $module), $verified))->filter()->first();
    }

    /**
     * @param  Closure(array{float, float}): bool  $verified
     * @return array{float, float}|null
     */
    protected static function within(BitImage $image, float $x, float $y, float $module, int $reach, Closure $verified): ?array
    {
        $left = max(0, (int) $x - $reach);
        $right = min($image->width - 1, (int) $x + $reach);
        $rows = array_filter(range((int) $y - $reach, (int) $y + $reach), fn (int $row) => $row >= 0 && $row < $image->height);

        /** @var array{float, float}|null */
        return collect($rows)
            ->flatMap(fn (int $row) => self::row($image, $row, $left, $right, $module))
            ->sortBy(fn (array $centre) => hypot($centre[0] - $x, $centre[1] - $y))
            ->first($verified);
    }

    /**
     * @return list<array{float, float}>
     */
    protected static function row(BitImage $image, int $y, int $left, int $right, float $module): array
    {
        preg_match_all('/\x01+|\x00+/', substr($image->row($y), $left, $right - $left + 1), $runs, PREG_OFFSET_CAPTURE);
        $starts = array_keys(array_filter(array_slice($runs[0], 0, max(0, count($runs[0]) - 3)), fn (array $run) => $run[0][0] === "\x01"));

        return array_values(array_filter(array_map(function (int $start) use ($image, $runs, $y, $left, $module): ?array {
            [, $before, $centre, $after] = array_slice($runs[0], $start, 4);

            if (! self::proportional([strlen($before[0]), strlen($centre[0]), strlen($after[0])], $module)) {
                return null;
            }

            $x = $left + $centre[1] + strlen($centre[0]) / 2;
            $vertical = self::vertical($image, (int) $x, $y, $module);

            return $vertical === null ? null : [$x, $vertical];
        }, $starts)));
    }

    protected static function vertical(BitImage $image, int $x, int $y, float $module): ?float
    {
        $reach = (int) ceil($module * 4);
        $line = implode(array_map(fn (int $step) => $image->at($x, $y + $step), range(-$reach, $reach)));
        $before = preg_match('/\A(\x01+)(\x00+)\x01/', strrev(substr($line, 0, $reach + 1)), $back);
        $after = preg_match('/\A(\x01+)(\x00+)\x01/', substr($line, $reach), $ahead);

        return $before === 1 && $after === 1 && self::proportional([strlen($back[2]), strlen($back[1]) + strlen($ahead[1]) - 1, strlen($ahead[2])], $module)
            ? $y + (strlen($ahead[1]) - strlen($back[1])) / 2 + 0.5
            : null;
    }

    /**
     * @param  list<int>  $counts
     */
    protected static function proportional(array $counts, float $module): bool
    {
        return array_all($counts, fn (int $count) => abs($module - $count) < max(1.0, $module / 2));
    }
}
