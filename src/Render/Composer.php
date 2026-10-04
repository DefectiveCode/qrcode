<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

use DefectiveCode\QrCode\Matrix;

class Composer
{
    public function compose(Matrix $matrix, Style $style): Canvas
    {
        return new Canvas(
            size: $style->size,
            extent: $matrix->size + $style->margin * 2,
            background: $style->fill->background,
            layers: [
                new Layer($style->module->path(ModuleGrid::withoutFinders($matrix))->translate($style->margin, $style->margin), $style->fill->foreground),
                ...$this->eyes($matrix, $style),
            ],
        );
    }

    /**
     * @return array<int, Layer>
     */
    protected function eyes(Matrix $matrix, Style $style): array
    {
        return collect([
            [0, 0, 0],
            [$matrix->size - 7, 0, 90],
            [0, $matrix->size - 7, 270],
        ])->flatMap(fn (array $corner) => [
            new Layer($this->place($style->eye->outer(), ...$corner, margin: $style->margin), $style->fill->foreground),
            new Layer($this->place($style->eye->inner(), ...$corner, margin: $style->margin), $style->fill->foreground),
        ])->all();
    }

    protected function place(Path $path, int $x, int $y, int $degrees, int $margin): Path
    {
        return $path->rotate($degrees, 3.5, 3.5)->translate($x + $margin, $y + $margin);
    }
}
