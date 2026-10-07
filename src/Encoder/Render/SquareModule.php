<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

class SquareModule implements ModuleShape
{
    public function path(ModuleGrid $grid): Path
    {
        return new Path($grid->runs()->flatMap(fn (Run $run) => (new Path)->rectangle($run->x, $run->y, $run->length, 1)->operations())->all());
    }
}
