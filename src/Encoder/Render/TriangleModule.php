<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Exceptions\InvalidShape;

class TriangleModule implements ModuleShape
{
    public function __construct(protected float $size = 1.0)
    {
        if (! ($size >= 0.9 && $size <= 1)) {
            throw InvalidShape::between('size', $size, 0.9, 1);
        }
    }

    public function path(ModuleGrid $grid): Path
    {
        return new Path($grid->darkModules()->flatMap(fn (Module $module) => $this->triangle($module->x + 0.5, $module->y + 0.5, $this->size / 2)->operations())->all());
    }

    protected function triangle(float $x, float $y, float $reach): Path
    {
        return (new Path)->polygon([[$x, $y - $reach], [$x + $reach, $y + $reach], [$x - $reach, $y + $reach]]);
    }
}
