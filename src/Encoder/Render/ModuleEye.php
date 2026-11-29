<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

readonly class ModuleEye implements EyeShape
{
    public function __construct(public ModuleShape $module) {}

    public function outer(): Path
    {
        return $this->module->path(ModuleGrid::of(7, '1111111'.str_repeat('1000001', 5).'1111111'));
    }

    public function inner(): Path
    {
        return $this->module->path(ModuleGrid::of(3, str_repeat('1', 9)))->translate(2, 2);
    }
}
