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
            margin: $style->margin,
        );
    }

    /**
     * @return array<int, Layer>
     */
    protected function eyes(Matrix $matrix, Style $style): array
    {
        return collect(Corner::cases())->flatMap(fn (Corner $corner) => [
            new Layer($this->place($style->eye->outer(), $corner, $matrix, $style), $style->fill->frameFor($corner)),
            new Layer($this->place($style->eye->inner(), $corner, $matrix, $style), $style->fill->ballFor($corner)),
        ])->all();
    }

    protected function place(Path $path, Corner $corner, Matrix $matrix, Style $style): Path
    {
        [$x, $y, $degrees] = $corner->placement($matrix->size);

        return $path->rotate($degrees, 3.5, 3.5)->translate($x + $style->margin, $y + $style->margin);
    }
}
