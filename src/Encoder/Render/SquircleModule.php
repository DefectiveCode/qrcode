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
        return new Path($grid->darkModules()->flatMap(fn (Module $module) => $this->squircle($module->x + 0.5, $module->y + 0.5, $this->size / 2)->operations())->all());
    }

    protected function squircle(float $x, float $y, float $reach): Path
    {
        $handle = $reach * self::HANDLE;

        return (new Path)
            ->move($x + $reach, $y)
            ->curve($x + $reach, $y + $handle, $x + $handle, $y + $reach, $x, $y + $reach)
            ->curve($x - $handle, $y + $reach, $x - $reach, $y + $handle, $x - $reach, $y)
            ->curve($x - $reach, $y - $handle, $x - $handle, $y - $reach, $x, $y - $reach)
            ->curve($x + $handle, $y - $reach, $x + $reach, $y - $handle, $x + $reach, $y)
            ->close();
    }
}
