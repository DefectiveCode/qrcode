<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Exceptions\InvalidShape;

class DiamondModule implements ModuleShape
{
    public function __construct(protected float $size = 0.9)
    {
        if (! ($size > 0 && $size <= 1)) {
            throw InvalidShape::for('size', $size, 1);
        }
    }

    public function path(ModuleGrid $grid): Path
    {
        return new Path($grid->darkModules()->flatMap(fn (Module $module) => $this->diamond($module->x + 0.5, $module->y + 0.5, $this->size / 2)->operations())->all());
    }

    protected function diamond(float $x, float $y, float $reach): Path
    {
        return (new Path)->polygon([[$x, $y - $reach], [$x + $reach, $y], [$x, $y + $reach], [$x - $reach, $y]]);
    }
}
