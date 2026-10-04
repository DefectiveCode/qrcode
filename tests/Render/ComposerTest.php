<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render;

use DefectiveCode\QrCode\Matrix;
use DefectiveCode\QrCode\Render\Eye;
use DefectiveCode\QrCode\Render\Fill;
use DefectiveCode\QrCode\Render\Path;
use DefectiveCode\QrCode\Render\Color;
use DefectiveCode\QrCode\Render\Layer;
use DefectiveCode\QrCode\Render\Style;
use DefectiveCode\QrCode\EncodeOptions;
use DefectiveCode\QrCode\Render\Corner;
use DefectiveCode\QrCode\Php\PhpEncoder;
use DefectiveCode\QrCode\Render\EyeBall;
use DefectiveCode\QrCode\Render\EyeFill;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Render\Composer;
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
        $style = new Style(eye: new Eye(ball: new class implements EyeBall
        {
            public function path(): Path
            {
                return (new Path)->rectangle(2, 2, 3, 1)->rectangle(2, 3, 1, 1);
            }
        }));
        $paths = collect((new Composer)->compose($matrix, $style)->layers)->map(fn (Layer $layer) => SvgPath::of($layer->path));
        $eye = fn (int $left, int $top) => Raster::grid(7, fn (int $x, int $y) => $paths->contains(fn (SvgPath $path) => $path->contains($left + $x + $style->margin + 0.5, $top + $y + $style->margin + 0.5)));

        $this->assertSame("#######\n#.....#\n#.###.#\n#.#...#\n#.....#\n#.....#\n#######", $eye(0, 0));
        $this->assertSame("#######\n#.....#\n#..##.#\n#...#.#\n#...#.#\n#.....#\n#######", $eye($matrix->size - 7, 0));
        $this->assertSame("#######\n#.....#\n#.#...#\n#.#...#\n#.##..#\n#.....#\n#######", $eye(0, $matrix->size - 7));
    }

    public function testItPaintsEveryEyeWithTheForegroundByDefault(): void
    {
        $paints = collect((new Composer)->compose($this->matrix(1), new Style)->layers)->map(fn (Layer $layer) => $layer->paint);

        $this->assertEquals(array_fill(0, 7, Color::black()), $paints->all());
    }

    public function testItPaintsEachEyeFrameAndBallWithItsResolvedPaint(): void
    {
        $fill = new Fill(
            foreground: Color::black(),
            eye: new EyeFill(frame: Color::hex('#1e3a8a')),
            corners: [Corner::TopRight->name => new EyeFill(ball: Color::hex('#b91c1c')), Corner::BottomLeft->name => new EyeFill(frame: Color::hex('#166534'))],
        );
        $paints = collect((new Composer)->compose($this->matrix(1), new Style(fill: $fill))->layers)->skip(1)->map(fn (Layer $layer) => $layer->paint)->values();

        $this->assertEquals([
            Color::hex('#1e3a8a'), Color::black(),
            Color::hex('#1e3a8a'), Color::hex('#b91c1c'),
            Color::hex('#166534'), Color::black(),
        ], $paints->all());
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
