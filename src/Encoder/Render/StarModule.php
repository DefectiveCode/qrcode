<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Exceptions\InvalidShape;

class StarModule implements ModuleShape
{
    public function __construct(protected float $inner = 0.7)
    {
        if (! ($inner >= 0.7 && $inner < 1)) {
            throw InvalidShape::below('inner', $inner, '0.7', 1);
        }
    }

    public function path(ModuleGrid $grid): Path
    {
        return $grid->cells(fn (Module $module) => (new Path)->regular($module->x + 0.5, $module->y + 0.5, array_merge(...array_fill(0, 5, [0.5, 0.5 * $this->inner]))));
    }
}
