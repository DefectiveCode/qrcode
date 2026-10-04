<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render\Backend;

use DefectiveCode\QrCode\Render\Eye;
use DefectiveCode\QrCode\Render\Path;
use DefectiveCode\QrCode\Render\Color;
use DefectiveCode\QrCode\Render\Layer;
use DefectiveCode\QrCode\Render\Paint;
use DefectiveCode\QrCode\Render\Style;
use DefectiveCode\QrCode\EncodeOptions;
use DefectiveCode\QrCode\Render\Canvas;
use DefectiveCode\QrCode\Php\PhpEncoder;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Render\Composer;
use DefectiveCode\QrCode\Render\ModuleShape;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Tests\Fixtures\SvgPath;
use DefectiveCode\QrCode\Render\Backend\SvgBackend;
use DefectiveCode\QrCode\Exceptions\UnsupportedPaint;
use PHPUnit\Framework\Attributes\DataProviderExternal;

class SvgBackendTest extends TestCase
{
    public function testItWritesTheCanvasInModuleUnits(): void
    {
        $canvas = new Canvas(300, 10, Color::white(), [
            new Layer((new Path)->rectangle(1, 2, 3, 1)->move(0.5, 1.25)->curve(1.125, 2, 3, 4, 5.5, 6)->close(), new Color(255, 0, 16, 128)),
        ]);

        $this->assertSame(
            '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="300" viewBox="0 0 10 10"><rect width="100%" height="100%" fill="#ffffff" fill-opacity="1"/><path d="M1 2L4 2L4 3L1 3ZM0.5 1.25C1.125 2 3 4 5.5 6Z" fill="#ff0010" fill-opacity="0.502"/></svg>',
            (new SvgBackend)->draw($canvas),
        );
    }

    #[DataProvider('versions')]
    public function testItsPathsRasterizeBackToTheMatrix(int $version): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: $version));
        $style = new Style;
        $paths = collect(SvgPath::all((new SvgBackend)->draw((new Composer)->compose($matrix, $style))));

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), SvgPath::rasterize($paths, $style->margin, $matrix->size));
    }

    #[DataProviderExternal(Raster::class, 'shapes')]
    public function testItsShapedPathsRasterizeBackToTheMatrix(ModuleShape $shape): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: 7));
        $style = new Style(module: $shape);
        $paths = collect(SvgPath::all((new SvgBackend)->draw((new Composer)->compose($matrix, $style))));

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), SvgPath::rasterize($paths, $style->margin, $matrix->size));
    }

    public function testItDrawsTheCurveOfACircle(): void
    {
        $path = SvgPath::all((new SvgBackend)->draw(Raster::circle()))[0];

        $this->assertTrue($path->contains(Raster::INSIDE, Raster::INSIDE));
        $this->assertFalse($path->contains(Raster::OUTSIDE, Raster::OUTSIDE));
    }

    #[DataProviderExternal(Raster::class, 'drawable')]
    public function testItFillsHoleContractShapes(Path $path, string $expected): void
    {
        $svg = SvgPath::all((new SvgBackend)->draw(Raster::shape($path)))[0];

        $this->assertSame($expected, collect(Raster::POINTS)->map(fn (array $point) => $svg->contains($point[0], $point[1]) ? '#' : '.')->implode(''));
    }

    #[DataProviderExternal(Raster::class, 'eyes')]
    public function testItDrawsEveryFrameAndBallAsARing(Eye $eye): void
    {
        $paths = collect(SvgPath::all((new SvgBackend)->draw(Raster::eye($eye))));

        $this->assertSame(Raster::EYE, collect(Raster::EYE_POINTS)->map(fn (array $point) => $paths->contains(fn (SvgPath $path) => $path->contains($point[0], $point[1])) ? '#' : '.')->implode(''));
    }

    public function testItRejectsAPaintItCannotDraw(): void
    {
        $this->expectException(UnsupportedPaint::class);

        (new SvgBackend)->draw(new Canvas(300, 10, Color::white(), [new Layer((new Path)->rectangle(1, 1, 1, 1), new class implements Paint
        {
            public function colors(): array
            {
                return [];
            }
        })]));
    }

    /**
     * @return array<string, array{int}>
     */
    public static function versions(): array
    {
        return ['v1' => [1], 'v7' => [7], 'v40' => [40]];
    }
}
