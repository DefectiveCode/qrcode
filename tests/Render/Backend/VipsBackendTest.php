<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render\Backend;

use DefectiveCode\QrCode\Render\Eye;
use DefectiveCode\QrCode\Render\Path;
use DefectiveCode\QrCode\Render\Style;
use DefectiveCode\QrCode\EncodeOptions;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Php\PhpEncoder;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Render\ModuleShape;
use DefectiveCode\QrCode\Render\LinearGradient;
use DefectiveCode\QrCode\Render\RadialGradient;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Render\Backend\GdBackend;
use DefectiveCode\QrCode\Tests\Fixtures\Gradients;
use DefectiveCode\QrCode\Render\Backend\VipsBackend;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use DefectiveCode\QrCode\Render\Backend\ImagickBackend;

class VipsBackendTest extends TestCase
{
    #[Group('vips')]
    #[DataProviderExternal(Raster::class, 'sizes')]
    public function testItsModuleCentresMatchTheMatrix(int $version, int $size): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: $version));

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), Raster::centres(new VipsBackend, $matrix, new Style(size: $size)));
    }

    #[Group('vips')]
    #[DataProviderExternal(Raster::class, 'shapeSizes')]
    public function testItsShapedModuleCentresMatchTheMatrix(ModuleShape $shape, int $version, int $size): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: $version));

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), Raster::centres(new VipsBackend, $matrix, new Style(size: $size, module: $shape)));
    }

    #[Group('imagick')]
    #[Group('vips')]
    #[DataProviderExternal(Raster::class, 'sizes')]
    public function testItAgreesWithGdAndImagickAtEveryModuleCentre(int $version, int $size): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: $version));
        $style = new Style(size: $size);
        $gd = Raster::centres(new GdBackend, $matrix, $style);

        $this->assertSame($gd, Raster::centres(new ImagickBackend, $matrix, $style));
        $this->assertSame($gd, Raster::centres(new VipsBackend, $matrix, $style));
    }

    #[Group('vips')]
    public function testItDrawsTheCurveOfACircle(): void
    {
        $this->assertSame([true, false], Raster::curve(new VipsBackend));
    }

    #[Group('vips')]
    #[DataProviderExternal(Raster::class, 'drawable')]
    public function testItFillsHoleContractShapes(Path $path, string $expected): void
    {
        $this->assertSame($expected, Raster::holes(new VipsBackend, $path));
    }

    #[Group('vips')]
    #[DataProviderExternal(Raster::class, 'eyes')]
    public function testItDrawsEveryFrameAndBallAsARing(Eye $eye): void
    {
        $this->assertSame(Raster::EYE, Raster::rings(new VipsBackend, $eye));
    }

    #[Group('vips')]
    #[DataProviderExternal(Gradients::class, 'cases')]
    public function testItPaintsGradientsAtTheirAnalyticColour(LinearGradient|RadialGradient $gradient): void
    {
        $this->assertLessThanOrEqual(Gradients::TOLERANCE, max(0.0, ...Gradients::deltas(new VipsBackend, $gradient)));
    }
}
