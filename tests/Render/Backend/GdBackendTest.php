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
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Php\PhpEncoder;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Render\Gradient;
use DefectiveCode\QrCode\Render\Formats\Png;
use DefectiveCode\QrCode\Render\ModuleShape;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Render\Backend\GdBackend;
use DefectiveCode\QrCode\Tests\Fixtures\Gradients;
use DefectiveCode\QrCode\Render\Backend\VipsBackend;
use DefectiveCode\QrCode\Exceptions\UnsupportedPaint;
use DefectiveCode\QrCode\Exceptions\UnsupportedShape;
use PHPUnit\Framework\Attributes\DataProviderExternal;

class GdBackendTest extends TestCase
{
    #[DataProviderExternal(Raster::class, 'sizes')]
    public function testItsModuleCentresMatchTheMatrix(int $version, int $size): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: $version));

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), Raster::centres(new GdBackend, $matrix, new Style(size: $size)));
    }

    #[DataProviderExternal(Raster::class, 'shapeSizes')]
    public function testItsShapedModuleCentresMatchTheMatrix(ModuleShape $shape, int $version, int $size): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: $version));

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), Raster::centres(new GdBackend, $matrix, new Style(size: $size, module: $shape)));
    }

    #[Group('vips')]
    #[DataProviderExternal(Raster::class, 'shapes')]
    public function testItInksOneShapedModuleLikeLibvips(ModuleShape $shape): void
    {
        $vips = Raster::ink(Raster::image((new VipsBackend)->draw(Raster::modules($shape, '#'), new Png)));

        $this->assertEqualsWithDelta($vips, Raster::ink(Raster::image((new GdBackend)->draw(Raster::modules($shape, '#'), new Png))), 0.03 * $vips);
    }

    #[Group('vips')]
    #[DataProviderExternal(Raster::class, 'joins')]
    public function testItInksJoinedShapedModulesLikeLibvips(ModuleShape $shape): void
    {
        $vips = Raster::ink(Raster::image((new VipsBackend)->draw(Raster::modules($shape, '##.', '#.#', '..#'), new Png)));

        $this->assertEqualsWithDelta($vips, Raster::ink(Raster::image((new GdBackend)->draw(Raster::modules($shape, '##.', '#.#', '..#'), new Png))), 0.03 * $vips);
    }

    /**
     * @param  int<1, max>  $size
     * @param  int<1, max>  $extent
     */
    #[DataProviderExternal(Raster::class, 'scales')]
    public function testItInksOneModuleToItsArea(int $size, int $extent): void
    {
        $image = Raster::image((new GdBackend)->draw(new Canvas($size, $extent, Color::white(), [new Layer((new Path)->rectangle(2, 2, 1, 1), Color::black())]), new Png));

        $this->assertEqualsWithDelta(($size / $extent) ** 2, Raster::ink($image), 0.03 * ($size / $extent) ** 2);
    }

    public function testItDrawsTheCurveOfACircle(): void
    {
        $this->assertSame([true, false], Raster::curve(new GdBackend));
    }

    #[DataProviderExternal(Raster::class, 'drawable')]
    public function testItFillsHoleContractShapes(Path $path, string $expected): void
    {
        $this->assertSame($expected, Raster::holes(new GdBackend, $path));
    }

    #[DataProviderExternal(Raster::class, 'eyes')]
    public function testItDrawsEveryFrameAndBallAsARing(Eye $eye): void
    {
        $this->assertSame(Raster::EYE, Raster::rings(new GdBackend, $eye));
    }

    #[DataProviderExternal(Raster::class, 'undrawable')]
    public function testItRejectsAShapeItCannotDraw(Path $path): void
    {
        $this->expectException(UnsupportedShape::class);
        $this->expectExceptionMessage("GD can't draw this path; use the Imagick or libvips engine");

        (new GdBackend)->draw(Raster::shape($path), new Png);
    }

    public function testItRejectsASubpathWithFewerThanThreePoints(): void
    {
        $this->expectException(UnsupportedShape::class);

        (new GdBackend)->draw(new Canvas(100, 10, Color::white(), [new Layer((new Path)->rectangle(1, 1, 8, 8)->move(3, 3)->line(4, 4)->close(), Color::black())]), new Png);
    }

    public function testItRejectsAPaintItCannotDraw(): void
    {
        $this->expectException(UnsupportedPaint::class);

        (new GdBackend)->draw(new Canvas(300, 10, Color::white(), [new Layer((new Path)->rectangle(1, 1, 1, 1), new class implements Paint
        {
            public function colors(): array
            {
                return [];
            }
        })]), new Png);
    }

    #[DataProviderExternal(Gradients::class, 'cases')]
    public function testItPaintsGradientsAtTheirAnalyticColour(Gradient $gradient): void
    {
        $this->assertLessThanOrEqual(Gradients::TOLERANCE, max(0.0, ...Gradients::deltas(new GdBackend, $gradient)));
    }
}
