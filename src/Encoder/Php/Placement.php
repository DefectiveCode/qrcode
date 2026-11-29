<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Php;

use DefectiveCode\QrCode\Shared\Mask;
use DefectiveCode\QrCode\Shared\Symbol;
use DefectiveCode\QrCode\Shared\ModuleType;
use DefectiveCode\QrCode\Shared\FunctionMap;
use DefectiveCode\QrCode\Shared\ErrorCorrection;

class Placement
{
    /**
     * @param  list<int>  $codewords
     * @param  int<1, 40>  $version
     */
    public static function place(array $codewords, int $version): string
    {
        $map = FunctionMap::for($version);
        $bits = str_split(collect($codewords)->map(fn (int $codeword) => str_pad(decbin($codeword), 8, '0', STR_PAD_LEFT))->implode(''));

        return implode(array_replace(
            array_fill(0, $map->size * $map->size, "\x00"),
            array_combine(array_slice(Symbol::order($map), 0, count($bits)), array_map(fn (string $bit) => $bit === '1' ? "\x01" : "\x00", $bits)),
        ));
    }

    /**
     * @param  int<1, 40>  $version
     */
    public static function draw(string $placed, int $version, ErrorCorrection $errorCorrection, Mask $mask): string
    {
        $map = FunctionMap::for($version);
        $format = Symbol::formatBits($errorCorrection, $mask);

        return collect(range(0, $map->size * $map->size - 1))
            ->map(fn (int $index) => self::isDark($placed, $map, $format, $mask, $index % $map->size, intdiv($index, $map->size)) ? "\x01" : "\x00")
            ->implode('');
    }

    protected static function isDark(string $placed, FunctionMap $map, int $format, Mask $mask, int $x, int $y): bool
    {
        $size = $map->size;

        return match ($map->type($x, $y)) {
            ModuleType::Data => ($placed[$y * $size + $x] === "\x01") !== $mask->flips($x, $y),
            ModuleType::Separator => false,
            ModuleType::DarkModule => true,
            ModuleType::Timing => ($x === 6 ? $y : $x) % 2 === 0,
            ModuleType::Finder => self::isFinderDark($x, $y, $size),
            ModuleType::Alignment => self::isAlignmentDark($x, $y, $map->version),
            ModuleType::Format => ($format >> Symbol::formatIndex($x, $y, $size) & 1) === 1,
            ModuleType::Version => (Symbol::versionBits($map->version) >> Symbol::versionIndex($x, $y, $size) & 1) === 1,
        };
    }

    protected static function isFinderDark(int $x, int $y, int $size): bool
    {
        return max(abs($x - ($x < 7 ? 3 : $size - 4)), abs($y - ($y < 7 ? 3 : $size - 4))) !== 2;
    }

    protected static function isAlignmentDark(int $x, int $y, int $version): bool
    {
        $centres = collect(FunctionMap::alignmentCentres($version));

        return max(
            abs($x - $centres->first(fn (int $centre) => abs($centre - $x) <= 2)),
            abs($y - $centres->first(fn (int $centre) => abs($centre - $y) <= 2)),
        ) !== 1;
    }
}
