<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Php;

use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Shared\Mask;
use DefectiveCode\QrCode\Shared\Symbol;
use DefectiveCode\QrCode\Shared\FunctionMap;
use DefectiveCode\QrCode\Shared\ErrorCorrection;

class MaskPenalty
{
    /**
     * @param  int<1, 40>  $version
     */
    public static function best(string $placed, int $version, ErrorCorrection $errorCorrection): Mask
    {
        return collect(Mask::cases())
            ->mapWithKeys(fn (Mask $mask) => [$mask->value => self::score(Symbol::draw($placed, $version, $errorCorrection, $mask), FunctionMap::for($version)->size)])
            ->sort()
            ->keys()
            ->map(fn (int $value) => Mask::from($value))
            ->firstOrFail();
    }

    /**
     * @param  int<21, 177>  $size
     */
    protected static function score(string $modules, int $size): int
    {
        $rows = str_split($modules, $size);
        $columns = collect(range(0, $size - 1))->map(fn (int $x) => collect($rows)->map(fn (string $row) => $row[$x])->implode(''));
        $lines = collect($rows)->concat($columns);

        return $lines->sum(fn (string $line) => self::runs($line) + self::finderLike($line, $size))
            + self::blocks($rows)
            + self::balance(substr_count($modules, "\x01"), $size * $size);
    }

    protected static function runs(string $line): int
    {
        preg_match_all('/\x00{5,}|\x01{5,}/', $line, $matches);

        return collect($matches[0])->sum(fn (string $run) => strlen($run) - 2);
    }

    protected static function finderLike(string $line, int $size): int
    {
        $border = str_repeat("\x00", $size);

        preg_match_all('/\x00+|\x01+/', $border.$line.$border, $matches);

        return collect($matches[0])
            ->map(fn (string $run) => strlen($run))
            ->sliding(7, 2)
            ->sum(fn (Collection $window) => self::finderPatterns(...$window->values()->all())) * 40;
    }

    protected static function finderPatterns(int $leading, int $darkLeft, int $lightLeft, int $centre, int $lightRight, int $darkRight, int $trailing): int
    {
        return $darkLeft > 0 && $darkRight === $darkLeft && $lightLeft === $darkLeft && $centre === $darkLeft * 3 && $lightRight === $darkLeft
            ? (int) ($trailing >= $darkLeft * 4 && $leading >= $darkLeft) + (int) ($leading >= $darkLeft * 4 && $trailing >= $darkLeft)
            : 0;
    }

    /**
     * @param  list<string>  $rows
     */
    protected static function blocks(array $rows): int
    {
        return collect($rows)
            ->sliding(2)
            ->sum(fn (Collection $pair) => self::sameColourBlocks(...$pair->values()->all())) * 3;
    }

    protected static function sameColourBlocks(string $top, string $bottom): int
    {
        return substr_count((substr($top, 0, -1) ^ substr($top, 1)) | (substr($bottom, 0, -1) ^ substr($bottom, 1)) | substr($top ^ $bottom, 0, -1), "\x00");
    }

    protected static function balance(int $dark, int $total): int
    {
        return (intdiv(abs($dark * 20 - $total * 10) + $total - 1, $total) - 1) * 10;
    }
}
