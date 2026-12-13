<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use Closure;
use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Shared\Matrix;
use DefectiveCode\QrCode\Shared\ModuleType;

readonly class ModuleGrid
{
    /**
     * @param  int<1, max>  $size
     */
    protected function __construct(public int $size, protected string $modules) {}

    public static function withoutFinders(Matrix $matrix, ?Knockout $knockout = null): self
    {
        return new self($matrix->size, collect(range(0, $matrix->size ** 2 - 1))
            ->map(fn (int $index) => self::visible($matrix, $knockout, $index % $matrix->size, intdiv($index, $matrix->size)) ? '1' : '0')
            ->implode(''));
    }

    /**
     * @param  int<1, max>  $size
     */
    public static function of(int $size, string $modules): self
    {
        return new self($size, $modules);
    }

    public function isDark(int $x, int $y): bool
    {
        return $x >= 0 && $y >= 0 && $x < $this->size && $y < $this->size && $this->modules[$y * $this->size + $x] === '1';
    }

    /**
     * @return Collection<int, Module>
     */
    public function darkModules(): Collection
    {
        return $this->only('1');
    }

    /**
     * @return Collection<int, Module>
     */
    public function lightModules(): Collection
    {
        return $this->only('0');
    }

    /**
     * @return Collection<int, Run>
     */
    public function runs(Direction $direction = Direction::Horizontal): Collection
    {
        return $direction === Direction::Horizontal
            ? collect(str_split($this->modules, $this->size))->flatMap(fn (string $row, int $y) => $this->line($row)->map(fn (array $run) => new Run($run[0], $y, $run[1])))
            : collect(range(0, $this->size - 1))->flatMap(fn (int $x) => $this->line($this->column($x))->map(fn (array $run) => new Run($x, $run[0], $run[1], Direction::Vertical)));
    }

    /**
     * @param  Closure(Module): Path  $ink
     */
    public function cells(Closure $ink): Path
    {
        return new Path($this->darkModules()->flatMap(fn (Module $module) => $ink($module)->operations())->all());
    }

    /**
     * @return Closure(Path): int
     */
    public function pieces(): Closure
    {
        $pieces = [];

        foreach (array_keys(str_split($this->modules), '1', true) as $start) {
            $pending = isset($pieces[$start]) ? [] : [$start];

            while ($pending !== []) {
                $index = array_pop($pending);

                if (isset($pieces[$index])) {
                    continue;
                }

                $pieces[$index] = $start;
                [$x, $y] = [$index % $this->size, intdiv($index, $this->size)];

                foreach ([[$x + 1, $y], [$x - 1, $y], [$x, $y + 1], [$x, $y - 1]] as [$nextX, $nextY]) {
                    if ($this->isDark($nextX, $nextY)) {
                        $pending[] = $nextY * $this->size + $nextX;
                    }
                }
            }
        }

        return function (Path $ink) use ($pieces): int {
            [$left, $top, $right, $bottom] = $ink->bounds();
            [$centreX, $centreY] = [($left + $right) / 2, ($top + $bottom) / 2];
            [$x, $y] = [(int) floor($centreX), (int) floor($centreY)];

            return $pieces[$y * $this->size + ($this->isDark($x, $y) ? $x : $x + ($centreX <=> $x + 0.5))];
        };
    }

    public function neighbors(int $x, int $y): Neighbors
    {
        return new Neighbors(
            north: $this->isDark($x, $y - 1),
            east: $this->isDark($x + 1, $y),
            south: $this->isDark($x, $y + 1),
            west: $this->isDark($x - 1, $y),
            northEast: $this->isDark($x + 1, $y - 1),
            southEast: $this->isDark($x + 1, $y + 1),
            southWest: $this->isDark($x - 1, $y + 1),
            northWest: $this->isDark($x - 1, $y - 1),
        );
    }

    protected static function visible(Matrix $matrix, ?Knockout $knockout, int $x, int $y): bool
    {
        return $matrix->isDark($x, $y) && $matrix->type($x, $y) !== ModuleType::Finder && ! $knockout?->covers($x, $y);
    }

    /**
     * @return Collection<int, Module>
     */
    protected function only(string $state): Collection
    {
        return collect(array_keys(str_split($this->modules), $state, true))->map(fn (int $index) => new Module($index % $this->size, intdiv($index, $this->size)));
    }

    protected function column(int $x): string
    {
        return implode(array_map(fn (int $y) => $this->modules[$y * $this->size + $x], range(0, $this->size - 1)));
    }

    /**
     * @return Collection<int, array{int, int}>
     */
    protected function line(string $line): Collection
    {
        preg_match_all('/1+/', $line, $runs, PREG_OFFSET_CAPTURE);

        return collect($runs[0])->map(fn (array $run) => [$run[1], strlen($run[0])]);
    }
}
