<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Exceptions\InvalidShape;

class BarsModule implements ModuleShape
{
    public function __construct(protected Direction $direction = Direction::Horizontal, protected float $width = 0.9)
    {
        if (! ($width >= 0.84 && $width <= 1)) {
            throw InvalidShape::between('width', $width, 0.84, 1);
        }
    }

    public function path(ModuleGrid $grid): Path
    {
        return new Path($grid->runs($this->direction)->flatMap(fn (Run $run) => $this->bar($run)->operations())->all());
    }

    protected function bar(Run $run): Path
    {
        $inset = (1 - $this->width) / 2;
        $radius = $this->width / 2;

        return $run->direction === Direction::Horizontal
            ? (new Path)->roundedRectangle($run->x, $run->y + $inset, $run->length, $this->width, $radius, $radius, $radius, $radius)
            : (new Path)->roundedRectangle($run->x + $inset, $run->y, $this->width, $run->length, $radius, $radius, $radius, $radius);
    }
}
