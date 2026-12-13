<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use Illuminate\Support\Collection;

readonly class HalftoneSurrounds extends Path
{
    /**
     * @param  Collection<int, Module>  $cells
     */
    public function __construct(Collection $cells)
    {
        parent::__construct($cells
            ->keyBy(fn (Module $cell) => "{$cell->x}:{$cell->y}")
            ->flatMap(fn (Module $cell) => (new Path)
                ->rectangle($cell->x, $cell->y, 1, 1)
                ->rectangle($cell->x + 0.25, $cell->y + 0.25, 0.5, 0.5, clockwise: false)
                ->operations())
            ->all());
    }
}
