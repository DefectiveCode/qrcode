<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Exceptions\InvalidShape;

class VariedDotsModule implements ModuleShape
{
    public function __construct(protected int $seed = 0, protected float $min = 0.6, protected float $max = 1.0)
    {
        if (! ($min >= 0.6 && $min <= 1)) {
            throw InvalidShape::between('min', $min, 0.6, 1);
        }

        if (! ($max >= $min && $max <= 1)) {
            throw InvalidShape::between('max', $max, $min, 1);
        }

        if (! (($min + $max) / 2 >= 0.75)) {
            throw InvalidShape::between('average size', ($min + $max) / 2, 0.75, 1);
        }
    }

    public function path(ModuleGrid $grid): Path
    {
        return $grid->cells(fn (Module $module) => (new Path)->circle($module->x + 0.5, $module->y + 0.5, $this->size($module) / 2));
    }

    protected function size(Module $module): float
    {
        $size = round($this->min + ($this->max - $this->min) * hexdec(substr(hash('xxh3', "{$this->seed}:{$module->x}:{$module->y}"), 0, 8)) / 0xFFFFFFFF, 2);

        return max($this->min, min($this->max, $size));
    }
}
