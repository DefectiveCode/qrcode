<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared;

class Symbol
{
    /** @var array<int, list<int>> */
    protected static array $orders = [];

    public static function formatIndex(int $x, int $y, int $size): int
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

    public static function versionIndex(int $x, int $y, int $size): int
    {
        return $y < 6 ? $y * 3 + $x - $size + 11 : $x * 3 + $y - $size + 11;
    }

    public static function formatBits(ErrorCorrection $errorCorrection, Mask $mask): int
    {
        $data = $errorCorrection->formatBits() << 3 | $mask->value;

        return ($data << 10 | self::remainder($data, 10, 0x537)) ^ 0x5412;
    }

    public static function versionBits(int $version): int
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
    public static function order(FunctionMap $map): array
    {
        return self::$orders[$map->version] ??= self::positions($map);
    }

    /**
     * @return list<int>
     */
    protected static function positions(FunctionMap $map): array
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
