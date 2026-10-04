<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render\Backend;

use DefectiveCode\QrCode\Render\Eye;
use DefectiveCode\QrCode\Render\Path;
use DefectiveCode\QrCode\Render\Color;
use DefectiveCode\QrCode\Render\Layer;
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
use DefectiveCode\QrCode\Tests\Fixtures\Gradients;
use DefectiveCode\QrCode\Render\Backend\VipsBackend;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use DefectiveCode\QrCode\Render\Backend\ImagickBackend;

class ImagickBackendTest extends TestCase
{
    #[Group('imagick')]
    public function testItDrawsTheModulesUnderACommaDecimalLocale(): void
    {
        $locale = (string) setlocale(LC_ALL, '0');
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: 2));

        $this->assertNotFalse(setlocale(LC_ALL, 'de_DE.UTF-8'));

        try {
            $grid = Raster::centres(new ImagickBackend, $matrix, new Style);

            $this->assertSame('de_DE.UTF-8', setlocale(LC_NUMERIC, '0'));
        } finally {
            setlocale(LC_ALL, $locale);
        }

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), $grid);
    }

    /**
     * @param  int<1, max>  $size
     * @param  int<1, max>  $extent
     */
    #[Group('imagick')]
    #[Group('vips')]
    #[DataProviderExternal(Raster::class, 'scales')]
    public function testItInksOneModuleLikeLibvips(int $size, int $extent): void
    {
        $canvas = new Canvas($size, $extent, Color::white(), [new Layer((new Path)->rectangle(2, 2, 1, 1), Color::black())]);
        $vips = Raster::ink(Raster::image((new VipsBackend)->draw($canvas, new Png)));

        $this->assertEqualsWithDelta($vips, Raster::ink(Raster::image((new ImagickBackend)->draw($canvas, new Png))), 0.03 * $vips);
    }

    #[Group('imagick')]
    #[Group('vips')]
    #[DataProviderExternal(Raster::class, 'shapes')]
    public function testItInksOneShapedModuleLikeLibvips(ModuleShape $shape): void
    {
        $vips = Raster::ink(Raster::image((new VipsBackend)->draw(Raster::modules($shape, '#'), new Png)));

        $this->assertEqualsWithDelta($vips, Raster::ink(Raster::image((new ImagickBackend)->draw(Raster::modules($shape, '#'), new Png))), 0.03 * $vips);
    }

    #[Group('imagick')]
    #[Group('vips')]
    #[DataProviderExternal(Raster::class, 'joins')]
    public function testItInksJoinedShapedModulesLikeLibvips(ModuleShape $shape): void
    {
        $vips = Raster::ink(Raster::image((new VipsBackend)->draw(Raster::modules($shape, '##.', '#.#', '..#'), new Png)));

        $this->assertEqualsWithDelta($vips, Raster::ink(Raster::image((new ImagickBackend)->draw(Raster::modules($shape, '##.', '#.#', '..#'), new Png))), 0.03 * $vips);
    }

    #[Group('imagick')]
    #[DataProviderExternal(Raster::class, 'shapeSizes')]
    public function testItsShapedModuleCentresMatchTheMatrix(ModuleShape $shape, int $version, int $size): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: $version));

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), Raster::centres(new ImagickBackend, $matrix, new Style(size: $size, module: $shape)));
    }

    #[Group('imagick')]
    #[DataProviderExternal(Raster::class, 'sizes')]
    public function testItsModuleCentresMatchTheMatrix(int $version, int $size): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: $version));

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), Raster::centres(new ImagickBackend, $matrix, new Style(size: $size)));
    }

    #[Group('imagick')]
    public function testItDrawsTheCurveOfACircle(): void
    {
        $this->assertSame([true, false], Raster::curve(new ImagickBackend));
    }

    #[Group('imagick')]
    #[DataProviderExternal(Raster::class, 'drawable')]
    public function testItFillsHoleContractShapes(Path $path, string $expected): void
    {
        $this->assertSame($expected, Raster::holes(new ImagickBackend, $path));
    }

    #[Group('imagick')]
    #[DataProviderExternal(Raster::class, 'eyes')]
    public function testItDrawsEveryFrameAndBallAsARing(Eye $eye): void
    {
        $this->assertSame(Raster::EYE, Raster::rings(new ImagickBackend, $eye));
    }

    #[Group('imagick')]
    #[DataProviderExternal(Gradients::class, 'cases')]
    public function testItPaintsGradientsAtTheirAnalyticColour(Gradient $gradient): void
    {
        $this->assertLessThanOrEqual(Gradients::TOLERANCE, max(0.0, ...Gradients::deltas(new ImagickBackend, $gradient)));
    }
}
