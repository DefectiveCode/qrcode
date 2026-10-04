<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

use DefectiveCode\QrCode\Exceptions\InvalidShape;

class RoundedModule implements ModuleShape
{
    public function __construct(protected float $radius = 0.5)
    {
        if ($radius <= 0 || $radius > 0.5) {
            throw InvalidShape::for('radius', $radius, 0.5);
        }
    }

    public function path(ModuleGrid $grid): Path
    {
        return new Path([
            ...$grid->runs()->flatMap(fn (Run $run) => $this->tile($grid, $run)->operations()),
            ...$grid->lightModules()->flatMap(fn (Module $module) => $this->fillets($module)->operations()),
        ]);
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
            topRight: $grid->isDark($last, $run->y - 1) ? 0 : $this->radius,
            bottomRight: $grid->isDark($last, $run->y + 1) ? 0 : $this->radius,
            bottomLeft: $grid->isDark($run->x, $run->y + 1) ? 0 : $this->radius,
        );
    }

    protected function fillets(Module $module): Path
    {
        $around = $module->neighbors;

        return array_reduce(
            array_filter([
                [$around->north && $around->west && $around->northWest, Quadrant::TopLeft],
                [$around->north && $around->east && $around->northEast, Quadrant::TopRight],
                [$around->south && $around->east && $around->southEast, Quadrant::BottomRight],
                [$around->south && $around->west && $around->southWest, Quadrant::BottomLeft],
            ], fn (array $candidate) => $candidate[0]),
            fn (Path $path, array $candidate) => $path->fillet($module->x, $module->y, $candidate[1], $this->radius),
            new Path,
        );
    }
}
