<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Exceptions\InvalidShape;

class PlusModule implements ModuleShape
{
    public function __construct(protected float $size = 1.0, protected float $arm = 1 / 3)
    {
        if (! ($size >= 0.9 && $size <= 1)) {
            throw InvalidShape::between('size', $size, 0.9, 1);
        }

        if (! ($arm >= 1 / 3 && $arm < 1)) {
            throw InvalidShape::between('arm', $arm, 1 / 3, 1);
        }
    }

    public function path(ModuleGrid $grid): Path
    {
        return new Path($grid->darkModules()->flatMap(fn (Module $module) => $this->plus($module->x + 0.5, $module->y + 0.5, $this->size / 2, $this->size / 2 * $this->arm)->operations())->all());
    }

    protected function plus(float $x, float $y, float $reach, float $arm): Path
    {
        return (new Path)->polygon([
            [$x - $arm, $y - $reach], [$x + $arm, $y - $reach], [$x + $arm, $y - $arm], [$x + $reach, $y - $arm], [$x + $reach, $y + $arm], [$x + $arm, $y + $arm],
            [$x + $arm, $y + $reach], [$x - $arm, $y + $reach], [$x - $arm, $y + $arm], [$x - $reach, $y + $arm], [$x - $reach, $y - $arm], [$x - $arm, $y - $arm],
        ]);
    }
}
