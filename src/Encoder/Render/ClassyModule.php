<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

class ClassyModule extends RoundedModule
{
    protected function tile(ModuleGrid $grid, Run $run): Path
    {
        $last = $run->x + $run->length - 1;

        return (new Path)->roundedRectangle(
            $run->x,
            $run->y,
            $run->length,
            1,
            topLeft: $grid->isDark($run->x, $run->y - 1) ? 0 : $this->radius,
            bottomRight: $grid->isDark($last, $run->y + 1) ? 0 : $this->radius,
        );
    }

    /**
     * @return array<int, Quadrant>
     */
    protected function quadrants(Neighbors $around): array
    {
        return array_filter([
            $around->north && $around->west && $around->northWest ? Quadrant::TopLeft : null,
            $around->south && $around->east && $around->southEast ? Quadrant::BottomRight : null,
        ]);
    }
}
