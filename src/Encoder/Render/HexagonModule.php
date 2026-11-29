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
        return new Path($grid->darkModules()->flatMap(fn (Module $module) => $this->hexagon($module->x + 0.5, $module->y + 0.5, $this->size / 2)->operations())->all());
    }

    protected function hexagon(float $x, float $y, float $reach): Path
    {
        return (new Path)->polygon(array_map(fn (int $point) => [$x + sin(M_PI * $point / 3) * $reach, $y - cos(M_PI * $point / 3) * $reach], range(0, 5)));
    }
}
