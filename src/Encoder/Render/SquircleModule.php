<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Exceptions\InvalidShape;

class SquircleModule implements ModuleShape
{
    protected const float HANDLE = 0.9185;

    public function __construct(protected float $size = 0.9)
    {
        if (! ($size >= 0.8 && $size <= 1)) {
            throw InvalidShape::between('size', $size, 0.8, 1);
        }
    }

    public function path(ModuleGrid $grid): Path
    {
        return $grid->cells(fn (Module $module) => (new Path)->circle($module->x + 0.5, $module->y + 0.5, $this->size / 2, ratio: self::HANDLE));
    }
}
