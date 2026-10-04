<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render\Backend;

use GdImage;
use Imagick;
use DefectiveCode\QrCode\Render\Eye;
use DefectiveCode\QrCode\Render\Path;
use DefectiveCode\QrCode\Render\Style;
use DefectiveCode\QrCode\EncodeOptions;
use DefectiveCode\QrCode\Render\Format;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Php\PhpEncoder;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Render\Gradient;
use DefectiveCode\QrCode\Render\Resolution;
use DefectiveCode\QrCode\Render\Formats\Bmp;
use DefectiveCode\QrCode\Render\Formats\Eps;
use DefectiveCode\QrCode\Render\Formats\Gif;
use DefectiveCode\QrCode\Render\Formats\Png;
use DefectiveCode\QrCode\Render\Formats\Svg;
use DefectiveCode\QrCode\Render\ModuleShape;
use DefectiveCode\QrCode\Render\Formats\Avif;
use DefectiveCode\QrCode\Render\Formats\Jpeg;
use DefectiveCode\QrCode\Render\Formats\Tiff;
use DefectiveCode\QrCode\Render\Formats\WebP;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Render\Backend\GdBackend;
use DefectiveCode\QrCode\Tests\Fixtures\Gradients;
use DefectiveCode\QrCode\Render\Backend\VipsBackend;
use DefectiveCode\QrCode\Exceptions\UnsupportedFormat;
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
    public function testItPaintsGradientsAtTheirAnalyticColour(Gradient $gradient): void
    {
        $this->assertLessThanOrEqual(Gradients::TOLERANCE, max(0.0, ...Gradients::deltas(new VipsBackend, $gradient)));
    }

    #[Group('imagick')]
    #[Group('vips')]
    #[DataProvider('formats')]
    public function testItsModuleCentresMatchTheMatrixInEveryFormat(Format $format): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions);

        if (! (new VipsBackend)->supports($format)) {
            $this->expectException(UnsupportedFormat::class);
        }

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), Raster::centres(new VipsBackend, $matrix, new Style(size: 300), $format));
    }

    #[Group('vips')]
    public function testItWritesSmallerPngsAtHigherCompression(): void
    {
        $this->assertLessThan(strlen((new VipsBackend)->draw(Raster::circle(), new Png(compression: 0))), strlen((new VipsBackend)->draw(Raster::circle(), new Png(compression: 9))));
    }

    #[Group('vips')]
    public function testItWritesSmallerJpegsAtLowerQuality(): void
    {
        $this->assertLessThan(strlen((new VipsBackend)->draw(Raster::circle(), new Jpeg(quality: 95))), strlen((new VipsBackend)->draw(Raster::circle(), new Jpeg(quality: 20))));
    }

    #[Group('imagick')]
    #[Group('vips')]
    public function testItWritesLosslessWebPByDefault(): void
    {
        $this->assertSame($this->pixels(Raster::decode((new VipsBackend)->draw(Raster::circle(), new Png))), $this->pixels(Raster::decode((new VipsBackend)->draw(Raster::circle(), new WebP))));
    }

    #[Group('imagick')]
    #[Group('vips')]
    #[DataProvider('resolutions')]
    public function testItWritesTheDpi(Format&Resolution $format): void
    {
        $image = new Imagick;
        $image->readImageBlob((new VipsBackend)->draw(Raster::circle(), $format));
        $scale = $image->getImageUnits() === Imagick::RESOLUTION_PIXELSPERCENTIMETER ? 2.54 : 1.0;

        $this->assertEqualsWithDelta($format->dpi, $image->getImageResolution()['x'] * $scale, 1);
        $this->assertEqualsWithDelta($format->dpi, $image->getImageResolution()['y'] * $scale, 1);
    }

    #[Group('vips')]
    #[DataProvider('unsupported')]
    public function testItRefusesFormatsLibvipsCannotWrite(Format $format): void
    {
        $this->assertFalse((new VipsBackend)->supports($format));

        $this->expectException(UnsupportedFormat::class);

        (new VipsBackend)->draw(Raster::circle(), $format);
    }

    /**
     * @return array<string, array{Format}>
     */
    public static function formats(): array
    {
        return [
            'png' => [new Png],
            'jpeg' => [new Jpeg],
            'webp' => [new WebP],
            'avif' => [new Avif],
            'gif' => [new Gif],
            'tiff' => [new Tiff],
        ];
    }

    /**
     * @return array<string, array{Format&Resolution}>
     */
    public static function resolutions(): array
    {
        return [
            'png' => [new Png(dpi: 300)],
            'jpeg' => [new Jpeg(dpi: 300)],
            'tiff' => [new Tiff(dpi: 300)],
        ];
    }

    /**
     * @return array<string, array{Format}>
     */
    public static function unsupported(): array
    {
        return [
            'bmp' => [new Bmp],
            'svg' => [new Svg],
            'eps' => [new Eps],
        ];
    }

    /**
     * @return array<int, array{int, int, int}>
     */
    protected function pixels(GdImage $image): array
    {
        return collect(range(0, imagesy($image) - 1))
            ->flatMap(fn (int $y) => collect(range(0, imagesx($image) - 1))->map(fn (int $x) => Raster::rgb($image, $x, $y)))
            ->all();
    }
}
