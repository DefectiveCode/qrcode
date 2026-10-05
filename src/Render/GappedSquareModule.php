<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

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
        return new Path($grid->darkModules()->flatMap(fn (Module $module) => $this->square($module->x, $module->y, (1 - $this->size) / 2)->operations())->all());
    }

    protected function square(float $x, float $y, float $inset): Path
    {
        return (new Path)->rectangle($x + $inset, $y + $inset, $this->size, $this->size);
    }
}
