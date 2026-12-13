<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

class ClassyModule extends RoundedModule
{
    protected function corners(): array
    {
        return [$this->radius, 0, $this->radius, 0];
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
