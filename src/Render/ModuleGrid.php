<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

use DefectiveCode\QrCode\Matrix;
use Illuminate\Support\Collection;
use DefectiveCode\QrCode\ModuleType;

readonly class ModuleGrid
{
    public int $size;

    protected function __construct(protected Matrix $matrix)
    {
        $this->size = $matrix->size;
    }

    public static function withoutFinders(Matrix $matrix): self
    {
        return new self($matrix);
    }

    public function isDark(int $x, int $y): bool
    {
        return $x >= 0 && $y >= 0 && $x < $this->size && $y < $this->size
            && $this->matrix->isDark($x, $y)
            && $this->matrix->type($x, $y) !== ModuleType::Finder;
    }

    /**
     * @return Collection<int, Run>
     */
    public function runs(): Collection
    {
        return collect(range(0, $this->size - 1))->flatMap(fn (int $y) => $this->row($y));
    }

    /**
     * @return Collection<int, Run>
     */
    protected function row(int $y): Collection
    {
        $columns = collect(range(0, $this->size - 1));
        $ends = $columns->filter(fn (int $x) => $this->isDark($x, $y) && ! $this->isDark($x + 1, $y))->values();

        return $columns
            ->filter(fn (int $x) => $this->isDark($x, $y) && ! $this->isDark($x - 1, $y))
            ->values()
            ->map(fn (int $start, int $index) => new Run($start, $y, $ends[$index] - $start + 1));
    }
}
