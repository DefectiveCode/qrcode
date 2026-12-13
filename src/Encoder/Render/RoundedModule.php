<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Exceptions\InvalidShape;

class RoundedModule implements ModuleShape
{
    public function __construct(protected float $radius = 0.5)
    {
        if (! ($radius > 0 && $radius <= 0.5)) {
            throw InvalidShape::for('radius', $radius, 0.5);
        }
    }

    public function path(ModuleGrid $grid): Path
    {
        return new Path([
            ...$grid->runs()->flatMap(fn (Run $run) => $this->tile($grid, $run)->operations()),
            ...$grid->lightModules()->flatMap(fn (Module $module) => $this->fillets($grid, $module)->operations()),
        ]);
    }

    protected function tile(ModuleGrid $grid, Run $run): Path
    {
        $last = $run->x + $run->length - 1;

        [$topLeft, $topRight, $bottomRight, $bottomLeft] = $this->corners();

        return (new Path)->roundedRectangle(
            $run->x,
            $run->y,
            $run->length,
            1,
            topLeft: $grid->isDark($run->x, $run->y - 1) ? 0 : $topLeft,
            topRight: $grid->isDark($last, $run->y - 1) ? 0 : $topRight,
            bottomRight: $grid->isDark($last, $run->y + 1) ? 0 : $bottomRight,
            bottomLeft: $grid->isDark($run->x, $run->y + 1) ? 0 : $bottomLeft,
        );
    }

    /**
     * @return array{float, float, float, float}
     */
    protected function corners(): array
    {
        return [$this->radius, $this->radius, $this->radius, $this->radius];
    }

    protected function fillets(ModuleGrid $grid, Module $module): Path
    {
        return array_reduce(
            $this->quadrants($grid->neighbors($module->x, $module->y)),
            fn (Path $path, Quadrant $quadrant) => $path->fillet($module->x, $module->y, $quadrant, $this->radius),
            new Path,
        );
    }

    /**
     * @return array<int, Quadrant>
     */
    protected function quadrants(Neighbors $around): array
    {
        return array_filter([
            $around->north && $around->west && $around->northWest ? Quadrant::TopLeft : null,
            $around->north && $around->east && $around->northEast ? Quadrant::TopRight : null,
            $around->south && $around->east && $around->southEast ? Quadrant::BottomRight : null,
            $around->south && $around->west && $around->southWest ? Quadrant::BottomLeft : null,
        ]);
    }
}
