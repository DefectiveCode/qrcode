<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

readonly class Canvas
{
    protected const int MAX_PIXELS = 2048;

    /**
     * @param  int<1, max>  $size
     * @param  int<1, max>  $extent
     * @param  array<int, Layer>  $layers
     * @param  int<0, max>  $margin
     */
    public function __construct(public int $size, public int $extent, public Color $background, public array $layers, public int $margin = 0) {}

    /**
     * @return int<1, max>
     */
    public function supersample(): int
    {
        return max(1, min((int) ceil(2 * $this->size / $this->extent), intdiv(self::MAX_PIXELS, $this->extent)));
    }

    /**
     * @return array{int, int, int}
     */
    public function symbol(int $scale = 1): array
    {
        return [$this->margin * $scale, $this->margin * $scale, ($this->extent - 2 * $this->margin) * $scale];
    }
}
