<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Exceptions\InvalidShape;

class HeartModule implements ModuleShape
{
    public function __construct(protected float $size = 0.95)
    {
        if (! ($size >= 0.9 && $size <= 1)) {
            throw InvalidShape::between('size', $size, 0.9, 1);
        }
    }

    public function path(ModuleGrid $grid): Path
    {
        return new Path($grid->darkModules()->flatMap(fn (Module $module) => $this->heart($module->x + 0.5, $module->y + 0.5, $this->size / 2)->operations())->all());
    }

    protected function heart(float $x, float $y, float $reach): Path
    {
        return (new Path)
            ->move($x, $y + 0.9 * $reach)
            ->curve($x - 0.2 * $reach, $y + 0.7 * $reach, $x - $reach, $y + 0.2 * $reach, $x - $reach, $y - 0.3 * $reach)
            ->curve($x - $reach, $y - 0.8 * $reach, $x - 0.4 * $reach, $y - 1.05 * $reach, $x, $y - 0.55 * $reach)
            ->curve($x + 0.4 * $reach, $y - 1.05 * $reach, $x + $reach, $y - 0.8 * $reach, $x + $reach, $y - 0.3 * $reach)
            ->curve($x + $reach, $y + 0.2 * $reach, $x + 0.2 * $reach, $y + 0.7 * $reach, $x, $y + 0.9 * $reach)
            ->close();
    }
}
