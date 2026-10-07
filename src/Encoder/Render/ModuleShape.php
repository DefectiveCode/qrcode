<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

interface ModuleShape
{
    public function path(ModuleGrid $grid): Path;
}
