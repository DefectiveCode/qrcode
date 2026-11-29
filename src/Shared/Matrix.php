<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared;

use Illuminate\Support\Collection;

readonly class Matrix
{
    /** @var int<21, 177> */
    public int $size;

    /**
     * @param  int<1, 40>  $version
     */
    public function __construct(
        public int $version,
        public ErrorCorrection $errorCorrection,
        public Mask $mask,
        protected string $modules,
    ) {
        $this->size = $version * 4 + 17;
    }

    public function isDark(int $x, int $y): bool
    {
        return $this->modules[$y * $this->size + $x] === "\x01";
    }

    public function type(int $x, int $y): ModuleType
    {
        return FunctionMap::for($this->version)->type($x, $y);
    }

    /**
     * @return Collection<int, Collection<int, bool>>
     */
    public function rows(): Collection
    {
        return collect(str_split($this->modules, $this->size))
            ->map(fn (string $row) => collect(str_split($row))->map(fn (string $module) => $module === "\x01"));
    }
}
