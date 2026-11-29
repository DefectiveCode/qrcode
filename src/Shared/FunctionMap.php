<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared;

class FunctionMap
{
    /** @var array<int, self> */
    protected static array $maps = [];

    /** @var array<int, list<int>> */
    protected static array $centres = [];

    /**
     * @param  int<21, 177>  $size
     */
    protected function __construct(public readonly int $version, public readonly int $size, protected readonly string $types) {}

    /**
     * @param  int<1, 40>  $version
     */
    public static function for(int $version): self
    {
        return self::$maps[$version] ??= self::build($version, $version * 4 + 17);
    }

    public function type(int $x, int $y): ModuleType
    {
        return ModuleType::from(ord($this->types[$y * $this->size + $x]));
    }

    /**
     * @return list<int>
     */
    public static function alignmentCentres(int $version): array
    {
        return self::$centres[$version] ??= self::spacedCentres($version);
    }

    /**
     * @param  int<21, 177>  $size
     */
    protected static function build(int $version, int $size): self
    {
        return new self($version, $size, collect(range(0, $size * $size - 1))
            ->map(fn (int $index) => chr(self::classify($version, $size, $index % $size, intdiv($index, $size))->value))
            ->implode(''));
    }

    protected static function classify(int $version, int $size, int $x, int $y): ModuleType
    {
        return match (true) {
            self::inCorner($size, $x, $y, 7) => ModuleType::Finder,
            self::inCorner($size, $x, $y, 8) => ModuleType::Separator,
            $x === 8 && $y === $size - 8 => ModuleType::DarkModule,
            self::isFormat($size, $x, $y) => ModuleType::Format,
            self::isVersion($version, $size, $x, $y) => ModuleType::Version,
            self::isAlignment($version, $x, $y) => ModuleType::Alignment,
            $x === 6 || $y === 6 => ModuleType::Timing,
            default => ModuleType::Data,
        };
    }

    protected static function inCorner(int $size, int $x, int $y, int $extent): bool
    {
        return ($x < $extent && $y < $extent)
            || ($x >= $size - $extent && $y < $extent)
            || ($x < $extent && $y >= $size - $extent);
    }

    protected static function isFormat(int $size, int $x, int $y): bool
    {
        return ($y === 8 && (($x <= 8 && $x !== 6) || $x >= $size - 8))
            || ($x === 8 && (($y <= 8 && $y !== 6) || $y >= $size - 7));
    }

    protected static function isVersion(int $version, int $size, int $x, int $y): bool
    {
        return $version >= 7 && (
            ($x >= $size - 11 && $x <= $size - 9 && $y < 6)
            || ($y >= $size - 11 && $y <= $size - 9 && $x < 6)
        );
    }

    protected static function isAlignment(int $version, int $x, int $y): bool
    {
        $centres = collect(self::alignmentCentres($version));
        $last = $centres->count() - 1;
        $column = $centres->search(fn (int $centre) => abs($centre - $x) <= 2);
        $row = $centres->search(fn (int $centre) => abs($centre - $y) <= 2);

        return $column !== false && $row !== false && ! in_array([$column, $row], [[0, 0], [0, $last], [$last, 0]], true);
    }

    /**
     * @return list<int>
     */
    protected static function spacedCentres(int $version): array
    {
        if ($version === 1) {
            return [];
        }

        $count = intdiv($version, 7) + 2;
        $step = intdiv($version * 8 + $count * 3 + 5, $count * 4 - 4) * 2;

        return [6, ...array_map(fn (int $index) => $version * 4 + 10 - $index * $step, range($count - 2, 0))];
    }
}
