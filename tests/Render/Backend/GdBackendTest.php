<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render\Backend;

use GdImage;
use DefectiveCode\QrCode\Matrix;
use DefectiveCode\QrCode\Render\Eye;
use DefectiveCode\QrCode\Render\Path;
use DefectiveCode\QrCode\Render\Color;
use DefectiveCode\QrCode\Render\Layer;
use DefectiveCode\QrCode\Render\Paint;
use DefectiveCode\QrCode\Render\Style;
use DefectiveCode\QrCode\EncodeOptions;
use DefectiveCode\QrCode\Render\Canvas;
use DefectiveCode\QrCode\Render\Format;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Php\PhpEncoder;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Render\Composer;
use DefectiveCode\QrCode\Render\Gradient;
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
use DefectiveCode\QrCode\Exceptions\UnsupportedPaint;
use DefectiveCode\QrCode\Exceptions\UnsupportedShape;
use DefectiveCode\QrCode\Exceptions\UnsupportedFormat;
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

    #[DataProvider('formats')]
    public function testItWritesEachFormatWithTheMatrixAtItsModuleCentres(Format $format): void
    {
        $matrix = self::matrix();
        $canvas = self::canvas();
        $image = Raster::image($this->draw($canvas, $format));

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), Raster::grid($matrix->size, fn (int $x, int $y) => Raster::isDark(
            $image,
            (int) (($x + $canvas->margin + 0.5) * $canvas->size / $canvas->extent),
            (int) (($y + $canvas->margin + 0.5) * $canvas->size / $canvas->extent),
        )));
    }

    #[DataProvider('smaller')]
    public function testItWritesASmallerFileForTheSmallerSetting(Format $smaller, Format $larger): void
    {
        $this->assertLessThan(strlen($this->draw(self::canvas(), $larger)), strlen($this->draw(self::canvas(), $smaller)));
    }

    public function testItWritesAProgressiveJpegOnlyWhenAsked(): void
    {
        $this->assertSame([false, true], [
            str_contains($this->draw(self::canvas(), new Jpeg), "\xFF\xC2"),
            str_contains($this->draw(self::canvas(), new Jpeg(progressive: true)), "\xFF\xC2"),
        ]);
    }

    public function testItWritesLosslessWebPByDefault(): void
    {
        $this->assertSame(self::pixels(Raster::image($this->draw(self::canvas(100), new Png))), self::pixels(Raster::image($this->draw(self::canvas(100), new WebP))));
    }

    #[DataProvider('resolutions')]
    public function testItWritesTheDpi(Format $format): void
    {
        $this->assertEqualsWithDelta([300, 300], imageresolution(Raster::image($this->draw(self::canvas(), $format))), 1);
    }

    #[DataProvider('unsupported')]
    public function testItThrowsForAFormatGdCannotWrite(Format $format): void
    {
        $this->assertFalse((new GdBackend)->supports($format));
        $this->expectException(UnsupportedFormat::class);
        $this->expectExceptionMessage(sprintf("GdBackend can't write %s on this system.", strtoupper($format->name())));

        (new GdBackend)->draw(self::canvas(), $format);
    }

    /**
     * @return array<string, array{Format}>
     */
    public static function formats(): array
    {
        return ['png' => [new Png], 'jpeg' => [new Jpeg], 'gif' => [new Gif], 'webp' => [new WebP], 'avif' => [new Avif], 'bmp' => [new Bmp]];
    }

    /**
     * @return array<string, array{Format, Format}>
     */
    public static function smaller(): array
    {
        return [
            'png compression 9 than 0' => [new Png(compression: 9), new Png(compression: 0)],
            'jpeg quality 20 than 95' => [new Jpeg(quality: 20), new Jpeg(quality: 95)],
            'webp quality 20 than 95' => [new WebP(quality: 20), new WebP(quality: 95)],
            'avif quality 20 than 95' => [new Avif(quality: 20), new Avif(quality: 95)],
        ];
    }

    /**
     * @return array<string, array{Format}>
     */
    public static function resolutions(): array
    {
        return ['png' => [new Png(dpi: 300)], 'jpeg' => [new Jpeg(dpi: 300)]];
    }

    /**
     * @return array<string, array{Format}>
     */
    public static function unsupported(): array
    {
        return ['tiff' => [new Tiff], 'svg' => [new Svg], 'eps' => [new Eps]];
    }

    protected static function matrix(): Matrix
    {
        return (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: 7));
    }

    protected static function canvas(int $size = 301): Canvas
    {
        return (new Composer)->compose(self::matrix(), new Style(size: $size));
    }

    /**
     * @return array<int, int|false>
     */
    protected static function pixels(GdImage $image): array
    {
        return collect(range(0, imagesy($image) - 1))->flatMap(fn (int $y) => collect(range(0, imagesx($image) - 1))->map(fn (int $x) => imagecolorat($image, $x, $y)))->values()->all();
    }

    protected function draw(Canvas $canvas, Format $format): string
    {
        if (! (new GdBackend)->supports($format)) {
            $this->expectException(UnsupportedFormat::class);
        }

        return (new GdBackend)->draw($canvas, $format);
    }
}
