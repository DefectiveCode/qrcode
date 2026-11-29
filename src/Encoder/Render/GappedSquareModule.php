<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Exceptions\InvalidShape;

class GappedSquareModule implements ModuleShape
{
    public function __construct(protected float $size = 0.8)
    {
        if (! ($size >= 0.7 && $size <= 1)) {
            throw InvalidShape::between('size', $size, 0.7, 1);
        }
    }

    public function path(ModuleGrid $grid): Path
    {
        return new Path($grid->darkModules()->flatMap(fn (Module $module) => (new Path)->rectangle($module->x + (1 - $this->size) / 2, $module->y + (1 - $this->size) / 2, $this->size, $this->size)->operations())->all());
    }
}
