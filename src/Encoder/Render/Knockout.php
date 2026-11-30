<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Shared\Matrix;
use DefectiveCode\QrCode\Shared\Symbol;
use DefectiveCode\QrCode\Shared\Codewords;
use DefectiveCode\QrCode\Shared\ModuleType;
use DefectiveCode\QrCode\Shared\FunctionMap;
use DefectiveCode\QrCode\Exceptions\InvalidLogo;

readonly class Knockout
{
    protected const float SMALLEST = 0.01;

    public function __construct(public int $left, public int $top, public int $right, public int $bottom) {}

    public static function for(Matrix $matrix, Logo $logo): self
    {
        $centre = intdiv($matrix->size, 2);
        [$width, $height] = self::extent($matrix, $logo);
        [$halfX, $halfY] = [(int) ceil(round($width / 2 - 0.5, 9)) + $logo->padding, (int) ceil(round($height / 2 - 0.5, 9)) + $logo->padding];
        $knockout = new self($centre - $halfX, $centre - $halfY, $centre + $halfX, $centre + $halfY);
        $blocked = collect(range(max($knockout->left, 0), min($knockout->right, $matrix->size - 1)))
            ->crossJoin(range(max($knockout->top, 0), min($knockout->bottom, $matrix->size - 1)))
            ->map(fn (array $module) => $matrix->type($module[0], $module[1]))
            ->first(fn (ModuleType $type) => ! in_array($type, [ModuleType::Data, ModuleType::Alignment], true));

        return $blocked === null ? $knockout : throw InvalidLogo::overlaps($blocked);
    }

    /**
     * @return array{float, float}
     */
    public static function extent(Matrix $matrix, Logo $logo): array
    {
        $aspect = $logo->aspect();

        [$width, $height] = [$logo->scale * $matrix->size * min(1, $aspect), $logo->scale * $matrix->size * min(1, 1 / $aspect)];

        return min($width, $height) >= self::SMALLEST ? [$width, $height] : throw InvalidLogo::box($width, $height);
    }

    public function covers(int $x, int $y): bool
    {
        return $x >= $this->left && $x <= $this->right && $y >= $this->top && $y <= $this->bottom;
    }

    /**
     * @return Collection<int, int>
     */
    public function damage(Matrix $matrix): Collection
    {
        return collect(Symbol::order(FunctionMap::for($matrix->version)))
            ->filter(fn (int $index) => $this->covers($index % $matrix->size, intdiv($index, $matrix->size)))
            ->map(fn (int $index, int $bit) => intdiv($bit, 8))
            ->unique()
            ->filter(fn (int $codeword) => $codeword < Codewords::total($matrix->version))
            ->countBy(fn (int $codeword) => Codewords::block($codeword, $matrix->version, $matrix->errorCorrection));
    }
}
