<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Exceptions\InvalidShape;

class ConnectedDotsModule implements ModuleShape
{
    public function __construct(protected float $size = 0.8, protected float $bridge = 0.3)
    {
        if (! ($size >= 0.7 && $size <= 1)) {
            throw InvalidShape::between('size', $size, 0.7, 1);
        }

        if (! ($bridge >= 0.2 && $bridge <= $size)) {
            throw InvalidShape::between('bridge', $bridge, 0.2, $size);
        }
    }

    public function path(ModuleGrid $grid): Path
    {
        return new Path($grid->darkModules()->flatMap(fn (Module $module) => $this->dot($grid, $module)->operations())->all());
    }

    protected function dot(ModuleGrid $grid, Module $module): Path
    {
        $half = $this->bridge / 2;

        return new Path([
            ...(new Path)->circle($module->x + 0.5, $module->y + 0.5, $this->size / 2)->operations(),
            ...($grid->isDark($module->x + 1, $module->y) ? (new Path)->rectangle($module->x + 0.5, $module->y + 0.5 - $half, 1, $this->bridge)->operations() : []),
            ...($grid->isDark($module->x, $module->y + 1) ? (new Path)->rectangle($module->x + 0.5 - $half, $module->y + 0.5, $this->bridge, 1)->operations() : []),
        ]);
    }
}
