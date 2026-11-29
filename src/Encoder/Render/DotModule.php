<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Exceptions\InvalidShape;

class DotModule implements ModuleShape
{
    public function __construct(protected float $size = 0.84)
    {
        if (! ($size > 0 && $size <= 1)) {
            throw InvalidShape::for('size', $size, 1);
        }
    }

    public function path(ModuleGrid $grid): Path
    {
        return new Path($grid->darkModules()->flatMap(fn (Module $module) => (new Path)->circle($module->x + 0.5, $module->y + 0.5, $this->size / 2)->operations())->all());
    }
}
