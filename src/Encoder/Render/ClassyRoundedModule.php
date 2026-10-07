<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Exceptions\InvalidShape;

class ClassyRoundedModule extends ClassyModule
{
    public function __construct(float $radius = 0.5, protected float $soft = 0.15)
    {
        parent::__construct($radius);

        if (! ($soft >= 0 && $soft <= 0.5)) {
            throw InvalidShape::between('soft', $soft, 0, 0.5);
        }
    }

    protected function tile(ModuleGrid $grid, Run $run): Path
    {
        $last = $run->x + $run->length - 1;

        return (new Path)->roundedRectangle(
            $run->x,
            $run->y,
            $run->length,
            1,
            topLeft: $grid->isDark($run->x, $run->y - 1) ? 0 : $this->radius,
            topRight: $grid->isDark($last, $run->y - 1) ? 0 : $this->soft,
            bottomRight: $grid->isDark($last, $run->y + 1) ? 0 : $this->radius,
            bottomLeft: $grid->isDark($run->x, $run->y + 1) ? 0 : $this->soft,
        );
    }
}
