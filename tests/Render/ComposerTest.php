<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render;

use DefectiveCode\QrCode\Matrix;
use DefectiveCode\QrCode\Render\Path;
use DefectiveCode\QrCode\Render\Color;
use DefectiveCode\QrCode\Render\Layer;
use DefectiveCode\QrCode\Render\Style;
use DefectiveCode\QrCode\EncodeOptions;
use DefectiveCode\QrCode\Php\PhpEncoder;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Render\Composer;
use DefectiveCode\QrCode\Render\SquareEye;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Tests\Fixtures\SvgPath;

class ComposerTest extends TestCase
{
    public function testItSizesTheCanvasFromTheStyle(): void
    {
        $canvas = (new Composer)->compose($this->matrix(1), new Style(size: 500, margin: 2));

        $this->assertSame(500, $canvas->size);
        $this->assertSame(25, $canvas->extent);
        $this->assertEquals(Color::white(), $canvas->background);
        $this->assertCount(7, $canvas->layers);
        $this->assertContainsOnlyInstancesOf(Color::class, collect($canvas->layers)->map(fn (Layer $layer) => $layer->paint)->all());
    }

    #[DataProvider('versions')]
    public function testItsLayersRasterizeBackToTheMatrix(int $version): void
    {
        $matrix = $this->matrix($version);
        $style = new Style;
        $paths = collect((new Composer)->compose($matrix, $style)->layers)->map(fn (Layer $layer) => SvgPath::of($layer->path));

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), SvgPath::rasterize($paths, $style->margin, $matrix->size));
    }

    public function testItTurnsEachEyeToFaceItsCorner(): void
    {
        $matrix = $this->matrix(1);
        $style = new Style(eye: new class extends SquareEye
        {
            public function inner(): Path
            {
                return (new Path)->rectangle(2, 2, 3, 1)->rectangle(2, 3, 1, 1);
            }
        });
        $paths = collect((new Composer)->compose($matrix, $style)->layers)->map(fn (Layer $layer) => SvgPath::of($layer->path));
        $eye = fn (int $left, int $top) => Raster::grid(7, fn (int $x, int $y) => $paths->contains(fn (SvgPath $path) => $path->contains($left + $x + $style->margin + 0.5, $top + $y + $style->margin + 0.5)));

        $this->assertSame("#######\n#.....#\n#.###.#\n#.#...#\n#.....#\n#.....#\n#######", $eye(0, 0));
        $this->assertSame("#######\n#.....#\n#..##.#\n#...#.#\n#...#.#\n#.....#\n#######", $eye($matrix->size - 7, 0));
        $this->assertSame("#######\n#.....#\n#.#...#\n#.#...#\n#.##..#\n#.....#\n#######", $eye(0, $matrix->size - 7));
    }

    /**
     * @return array<string, array{int}>
     */
    public static function versions(): array
    {
        return ['v1' => [1], 'v7' => [7], 'v40' => [40]];
    }

    protected function matrix(int $version): Matrix
    {
        return (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: $version));
    }
}
