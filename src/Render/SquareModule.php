<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

class SquareModule implements ModuleShape
{
    public function path(ModuleGrid $grid): Path
    {
        return $grid->runs()->reduce(
            fn (Path $path, Run $run) => $path->rectangle($run->x, $run->y, $run->length, 1),
            new Path,
        );
    }
}
