<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder\Php;

class Finders
{
    protected const int STEP = 2;

    /**
     * @return list<Finder>
     */
    public static function find(BitImage $image): array
    {
        $candidates = array_merge(...array_map(fn (int $y) => self::row($image, $y), array_filter(range(0, $image->height - 1), fn (int $y) => $y % self::STEP === 0)));

        return array_reduce($candidates, self::clustered(...), []);
    }

    /**
     * @param  list<Finder>  $clusters
     * @return list<Finder>
     */
    protected static function clustered(array $clusters, Finder $candidate): array
    {
        $match = array_find_key($clusters, fn (Finder $cluster) => $cluster->near($candidate));

        return $match === null ? [...$clusters, $candidate] : array_values(array_replace($clusters, [$match => $clusters[$match]->merged($candidate)]));
    }

    /**
     * @return list<Finder>
     */
    public static function row(BitImage $image, int $y): array
    {
        preg_match_all('/\x01+|\x00+/', $image->row($y), $runs, PREG_OFFSET_CAPTURE);
        $starts = array_keys(array_filter(array_slice($runs[0], 0, max(0, count($runs[0]) - 4)), fn (array $run) => $run[0][0] === "\x01"));

        return array_values(array_filter(array_map(fn (int $start) => self::candidate($image, array_slice($runs[0], $start, 5), $y), $starts)));
    }

    /**
     * @param  list<array{string, int}>  $window
     */
    protected static function candidate(BitImage $image, array $window, int $y): ?Finder
    {
        $counts = array_map(fn (array $run) => strlen($run[0]), $window);

        if (! self::proportional($counts)) {
            return null;
        }

        $vertical = self::cross($image, (int) ($window[2][1] + $counts[2] / 2), $y, array_sum($counts), 0, 1);
        $horizontal = $vertical === null ? null : self::cross($image, (int) ($window[2][1] + $counts[2] / 2), (int) $vertical[0], array_sum($counts), 1, 0);

        return $vertical === null || $horizontal === null || self::cross($image, (int) $horizontal[0], (int) $vertical[0], array_sum($counts), 1, 1, 0.75) === null
            ? null
            : new Finder($horizontal[0], $vertical[0], ($horizontal[1] + $vertical[1]) / 14);
    }

    /**
     * @return array{float, int}|null
     */
    protected static function cross(BitImage $image, int $x, int $y, int $total, int $dx, int $dy, float $tolerance = 0.5): ?array
    {
        $reach = $total * 2;
        $line = implode(array_map(fn (int $step) => $image->at($x + $step * $dx, $y + $step * $dy), range(-$reach, $reach)));
        $before = preg_match('/\A(\x01+)(\x00+)(\x01+)/', strrev(substr($line, 0, $reach + 1)), $back);
        $after = preg_match('/\A(\x01+)(\x00+)(\x01+)/', substr($line, $reach), $ahead);

        if ($before !== 1 || $after !== 1) {
            return null;
        }

        $counts = [strlen($back[3]), strlen($back[2]), strlen($back[1]) + strlen($ahead[1]) - 1, strlen($ahead[2]), strlen($ahead[3])];
        $centre = ($dx === 0 ? $y : $x) + (strlen($ahead[1]) - strlen($back[1])) / 2 + 0.5;

        return self::proportional($counts, $tolerance) ? [$centre, array_sum($counts)] : null;
    }

    /**
     * @param  list<int>  $counts
     */
    protected static function proportional(array $counts, float $tolerance = 0.5): bool
    {
        $module = array_sum($counts) / 7;
        $variance = $module * $tolerance;

        return array_sum($counts) >= 7
            && abs($module - $counts[0]) < $variance
            && abs($module - $counts[1]) < $variance
            && abs(3 * $module - $counts[2]) < 3 * $variance
            && abs($module - $counts[3]) < $variance
            && abs($module - $counts[4]) < $variance;
    }
}
