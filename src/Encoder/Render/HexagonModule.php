<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Exceptions\InvalidShape;

class HexagonModule implements ModuleShape
{
    public function __construct(protected float $size = 0.95)
    {
        if (! ($size >= 0.9 && $size <= 1)) {
            throw InvalidShape::between('size', $size, 0.9, 1);
        }
    }

    public function path(ModuleGrid $grid): Path
    {
        return $grid->cells(fn (Module $module) => (new Path)->regular($module->x + 0.5, $module->y + 0.5, array_fill(0, 6, $this->size / 2)));
    }
}
