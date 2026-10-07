<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Exceptions\InvalidShape;

class StarModule implements ModuleShape
{
    public function __construct(protected float $inner = 0.7)
    {
        if (! ($inner >= 0.7 && $inner < 1)) {
            throw InvalidShape::between('inner', $inner, 0.7, 1);
        }
    }

    public function path(ModuleGrid $grid): Path
    {
        return new Path($grid->darkModules()->flatMap(fn (Module $module) => $this->star($module->x + 0.5, $module->y + 0.5, 0.5)->operations())->all());
    }

    protected function star(float $x, float $y, float $reach): Path
    {
        return (new Path)->polygon(array_map(fn (int $point) => [
            $x + sin(M_PI * $point / 5) * $reach * ($point % 2 === 0 ? 1 : $this->inner),
            $y - cos(M_PI * $point / 5) * $reach * ($point % 2 === 0 ? 1 : $this->inner),
        ], range(0, 9)));
    }
}
