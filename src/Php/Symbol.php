<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Php;

use DefectiveCode\QrCode\Mask;
use DefectiveCode\QrCode\ModuleType;
use DefectiveCode\QrCode\FunctionMap;
use DefectiveCode\QrCode\ErrorCorrection;

class Symbol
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
            array_combine(array_slice(self::order($map), 0, count($bits)), array_map(fn (string $bit) => $bit === '1' ? "\x01" : "\x00", $bits)),
        ));
    }

    /**
     * @param  int<1, 40>  $version
     */
    public static function draw(string $placed, int $version, ErrorCorrection $errorCorrection, Mask $mask): string
    {
        $map = FunctionMap::for($version);
        $format = self::formatBits($errorCorrection, $mask);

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
            ModuleType::Format => ($format >> self::formatIndex($x, $y, $size) & 1) === 1,
            ModuleType::Version => (self::versionBits($map->version) >> self::versionIndex($x, $y, $size) & 1) === 1,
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

    protected static function formatIndex(int $x, int $y, int $size): int
    {
        return match (true) {
            $x === 8 && $y <= 5 => $y,
            $x === 8 && $y === 7 => 6,
            $x === 8 && $y === 8 => 7,
            $y === 8 && $x === 7 => 8,
            $y === 8 && $x <= 5 => 14 - $x,
            $y === 8 => $size - 1 - $x,
            default => $y - $size + 15,
        };
    }

    protected static function versionIndex(int $x, int $y, int $size): int
    {
        return $y < 6 ? $y * 3 + $x - $size + 11 : $x * 3 + $y - $size + 11;
    }

    protected static function formatBits(ErrorCorrection $errorCorrection, Mask $mask): int
    {
        $data = $errorCorrection->formatBits() << 3 | $mask->value;

        return ($data << 10 | self::remainder($data, 10, 0x537)) ^ 0x5412;
    }

    protected static function versionBits(int $version): int
    {
        return $version << 12 | self::remainder($version, 12, 0x1F25);
    }

    protected static function remainder(int $data, int $degree, int $generator): int
    {
        return array_reduce(range(1, $degree), fn (int $remainder) => $remainder << 1 ^ ($remainder >> $degree - 1) * $generator, $data);
    }

    /**
     * @return list<int>
     */
    protected static function order(FunctionMap $map): array
    {
        $size = $map->size;

        return array_values(collect(range($size - 1, 8, 2))
            ->concat([5, 3, 1])
            ->flatMap(fn (int $right) => collect((($right + 1) & 2) === 0 ? range($size - 1, 0) : range(0, $size - 1))
                ->flatMap(fn (int $y) => [[$right, $y], [$right - 1, $y]]))
            ->filter(fn (array $module) => $map->type($module[0], $module[1]) === ModuleType::Data)
            ->map(fn (array $module) => $module[1] * $size + $module[0])
            ->all());
    }
}
