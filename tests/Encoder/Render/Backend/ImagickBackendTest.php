<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render\Backend;

use Imagick;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Render\Eye;
use DefectiveCode\QrCode\Encoder\Render\Fill;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Encoder\Render\Path;
use DefectiveCode\QrCode\Encoder\Render\Stop;
use DefectiveCode\QrCode\Encoder\Render\Color;
use DefectiveCode\QrCode\Encoder\Render\Layer;
use DefectiveCode\QrCode\Encoder\Render\Space;
use DefectiveCode\QrCode\Encoder\Render\Style;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Encoder\Render\Canvas;
use DefectiveCode\QrCode\Encoder\Render\Format;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Encoder\Php\PhpEncoder;
use DefectiveCode\QrCode\Encoder\Render\Composer;
use DefectiveCode\QrCode\Encoder\Render\Gradient;
use DefectiveCode\QrCode\Tests\Fixtures\Gradients;
use DefectiveCode\QrCode\Encoder\Render\ImagePaint;
use DefectiveCode\QrCode\Encoder\Render\ImageStyle;
use DefectiveCode\QrCode\Encoder\Render\Formats\Bmp;
use DefectiveCode\QrCode\Encoder\Render\Formats\Eps;
use DefectiveCode\QrCode\Encoder\Render\Formats\Gif;
use DefectiveCode\QrCode\Encoder\Render\Formats\Png;
use DefectiveCode\QrCode\Encoder\Render\Formats\Svg;
use DefectiveCode\QrCode\Encoder\Render\ModuleShape;
use DefectiveCode\QrCode\Encoder\Render\Formats\Avif;
use DefectiveCode\QrCode\Encoder\Render\Formats\Jpeg;
use DefectiveCode\QrCode\Encoder\Render\Formats\Tiff;
use DefectiveCode\QrCode\Encoder\Render\Formats\WebP;
use DefectiveCode\QrCode\Encoder\Render\ImageRenderer;
use DefectiveCode\QrCode\Exceptions\UnsupportedFormat;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use DefectiveCode\QrCode\Encoder\Render\LinearGradient;
use DefectiveCode\QrCode\Encoder\Render\Backend\VipsBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\ImagickBackend;
use DefectiveCode\QrCode\Encoder\Render\Formats\TiffCompression;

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
        $vips = Raster::meanInk(new VipsBackend, Raster::crop($shape, '#'));

        $this->assertEqualsWithDelta($vips, Raster::meanInk(new ImagickBackend, Raster::crop($shape, '#')), 0.03 * $vips);
    }

    #[Group('imagick')]
    #[Group('vips')]
    #[DataProviderExternal(Raster::class, 'joins')]
    public function testItInksJoinedShapedModulesLikeLibvips(ModuleShape $shape): void
    {
        $vips = Raster::meanInk(new VipsBackend, Raster::crop($shape, '##.', '#.#', '..#'));

        $this->assertEqualsWithDelta($vips, Raster::meanInk(new ImagickBackend, Raster::crop($shape, '##.', '#.#', '..#')), 0.03 * $vips);
    }

    #[Group('imagick')]
    #[DataProviderExternal(Raster::class, 'shapeSizes')]
    public function testItsShapedModuleCentresMatchTheMatrix(ModuleShape $shape, int $version, int $size): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: $version));

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), Raster::centres(new ImagickBackend, $matrix, new Style(size: $size, module: $shape, ignoreScanLimits: true)));
    }

    #[Group('imagick')]
    #[DataProviderExternal(Raster::class, 'sizes')]
    public function testItsModuleCentresMatchTheMatrix(int $version, int $size): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: $version));

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), Raster::centres(new ImagickBackend, $matrix, new Style(size: $size, ignoreScanLimits: true)));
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

    #[Group('imagick')]
    public function testItClipsShapeGradientsBeforeCompositingOverlappingBounds(): void
    {
        $path = (new Path)
            ->rectangle(0, 0, 1, 1)
            ->polygon([[2, 0], [3, 0], [3, 3], [0, 3], [0, 2], [2, 2]])
            ->rectangle(0.25, 2.25, 0.5, 0.5, clockwise: false);
        $paint = new LinearGradient([new Stop(0, Color::hex('#181818')), new Stop(1, Color::hex('#b4b4b47f'))], 90, Space::Shape);
        $canvas = new Canvas(300, 3, Color::hex('#00000000'), [new Layer($path, $paint)]);
        $image = Raster::image((new ImagickBackend)->draw($canvas, new Png));
        $pixel = fn (int $x, int $y) => imagecolorsforindex($image, (int) imagecolorat($image, $x, $y));

        $this->assertEqualsWithDelta(['red' => 103, 'green' => 103, 'blue' => 103, 'alpha' => 32], $pixel(50, 50), 2);
        $this->assertEqualsWithDelta(['red' => 50, 'green' => 50, 'blue' => 50, 'alpha' => 11], $pixel(250, 50), 2);
        $this->assertSame(127, $pixel(150, 150)['alpha']);
        $this->assertSame(127, $pixel(50, 250)['alpha']);
    }

    #[Group('imagick')]
    #[DataProviderExternal(GdBackendTest::class, 'images')]
    public function testItPaintsEachImageStyleWithTheMatrixAtItsModuleCentres(ImageStyle $style, bool $tint): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: 7));

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), Raster::centres(new ImagickBackend, $matrix, new Style(size: 301, fill: new Fill(ImagePaint::fromBytes(Raster::picture('photo'), $style, tint: $tint)))));
    }

    /**
     * @param  list<array{int, int, array{int, int, int}}>  $expected
     */
    #[Group('imagick')]
    #[DataProviderExternal(GdBackendTest::class, 'logos')]
    public function testItStretchesALogoIntoItsBoxOverTheBackground(Logo $logo, array $expected): void
    {
        $image = Raster::image((new ImagickBackend)->draw(new Canvas(210, 21, Color::white(), [new Layer((new Path)->rectangle(8, 8, 5, 5), $logo)]), new Png));

        $this->assertEqualsWithDelta(array_column($expected, 2), array_map(fn (array $point) => Raster::rgb($image, $point[0], $point[1]), $expected), 3);
    }

    #[Group('imagick')]
    #[DataProvider('formats')]
    public function testItWritesEachFormatWithModuleCentreParity(Format $format): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: 2));

        if (! (new ImagickBackend)->supports($format)) {
            $this->markTestSkipped("Imagick can't write {$format->name()} here.");
        }

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), Raster::centres(new ImagickBackend, $matrix, new Style, $format));
    }

    #[Group('imagick')]
    public function testItCompressesPngByLevel(): void
    {
        $this->assertGreaterThan(strlen((new ImagickBackend)->draw(Raster::circle(), new Png(9))), strlen((new ImagickBackend)->draw(Raster::circle(), new Png(0))));
    }

    #[Group('imagick')]
    public function testItShrinksJpegAtLowerQuality(): void
    {
        $this->assertLessThan(strlen((new ImagickBackend)->draw(Raster::circle(), new Jpeg(95))), strlen((new ImagickBackend)->draw(Raster::circle(), new Jpeg(20))));
    }

    #[Group('imagick')]
    public function testItWritesAProgressiveJpegOnlyWhenAsked(): void
    {
        $this->assertStringContainsString("\xFF\xC2", (new ImagickBackend)->draw(Raster::circle(), new Jpeg(progressive: true)));
        $this->assertStringNotContainsString("\xFF\xC2", (new ImagickBackend)->draw(Raster::circle(), new Jpeg));
    }

    #[Group('imagick')]
    public function testItWritesLosslessWebPByDefault(): void
    {
        $webp = (new ImagickBackend)->draw(Raster::circle(), new WebP);

        $this->assertSame('VP8L', substr($webp, 12, 4));
        $this->assertLessThanOrEqual(1, Raster::difference(Raster::decode((new ImagickBackend)->draw(Raster::circle(), new Png)), Raster::decode($webp)));
    }

    #[Group('imagick')]
    public function testItRefusesToDrawOnImageMagick6(): void
    {
        $backend = new class extends ImagickBackend
        {
            protected static function version(): int
            {
                return 0x69C;
            }
        };

        $this->assertFalse($backend::current());
        $this->expectExceptionObject(UnsupportedFormat::imageMagick6());

        $backend->draw(Raster::circle(), new Png);
    }

    #[Group('imagick')]
    public function testItWritesLossyWebPWhenGivenAQuality(): void
    {
        $low = (new ImagickBackend)->draw(Raster::circle(), new WebP(20));

        $this->assertStringNotContainsString('VP8L', $low);
        $this->assertLessThan(strlen((new ImagickBackend)->draw(Raster::circle(), new WebP(95))), strlen($low));
    }

    #[Group('imagick')]
    public function testItShrinksAvifAtLowerQuality(): void
    {
        if (! (new ImagickBackend)->supports(new Avif)) {
            $this->markTestSkipped("Imagick can't write avif here.");
        }

        $this->assertLessThan(strlen((new ImagickBackend)->draw(Raster::circle(), new Avif(95))), strlen((new ImagickBackend)->draw(Raster::circle(), new Avif(20))));
    }

    #[Group('imagick')]
    public function testItKeepsATransparentAvifBackgroundTransparent(): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: 2));

        if (! (new ImagickBackend)->supports(new Avif)) {
            $this->markTestSkipped("Imagick can't write avif here.");
        }

        $image = Raster::image((new ImageRenderer(new ImagickBackend, new Avif))->render($matrix, new Style(fill: new Fill(background: Color::hex('#ffffff00')))));

        $this->assertSame(127, imagecolorat($image, 0, 0) >> 24 & 0x7F);
    }

    #[Group('imagick')]
    #[DataProvider('tiffCompressions')]
    public function testItWritesTheTiffCompression(TiffCompression $compression, int $expected): void
    {
        $image = new Imagick;
        $image->readImageBlob((new ImagickBackend)->draw(Raster::circle(), new Tiff($compression)));

        $this->assertSame($expected, $image->getImageCompression());
    }

    /**
     * @return array<string, array{TiffCompression, int}>
     */
    public static function tiffCompressions(): array
    {
        return ['deflate' => [TiffCompression::Deflate, Imagick::COMPRESSION_ZIP], 'lzw' => [TiffCompression::Lzw, Imagick::COMPRESSION_LZW], 'none' => [TiffCompression::None, Imagick::COMPRESSION_NO]];
    }

    #[Group('imagick')]
    public function testItPassesTheAvifEffortAsItsSpeed(): void
    {
        $backend = new class extends ImagickBackend
        {
            /**
             * @return array<string, string>
             */
            public function speed(Format $format): array
            {
                return $this->defines($format);
            }
        };

        $this->assertSame(['heic:speed' => '7'], $backend->speed(new Avif(effort: 2)));
    }

    #[Group('imagick')]
    public function testItDithersAGifOnlyWhenAsked(): void
    {
        $canvas = (new Composer)->compose((new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: 7)), new Style(size: 301, fill: new Fill(ImagePaint::fromBytes(Raster::picture('photo')))));

        $this->assertNotSame((new ImagickBackend)->draw($canvas, new Gif), (new ImagickBackend)->draw($canvas, new Gif(dither: true)));
    }

    #[Group('imagick')]
    public function testItWritesNoDateChunksIntoAPng(): void
    {
        $this->assertStringNotContainsString('date:', (new ImagickBackend)->draw(Raster::circle(), new Png));
    }

    #[Group('imagick')]
    public function testItCompressesTiffWithDeflate(): void
    {
        $this->assertLessThan(strlen((new ImagickBackend)->draw(Raster::circle(), new Tiff(TiffCompression::None))), strlen((new ImagickBackend)->draw(Raster::circle(), new Tiff)));
    }

    #[Group('imagick')]
    #[DataProvider('resolutions')]
    public function testItWritesTheDpi(Format $format): void
    {
        $this->assertEqualsWithDelta([300.0, 300.0], Raster::dpi((new ImagickBackend)->draw(Raster::circle(), $format)), 1.0);
    }

    #[Group('imagick')]
    #[DataProvider('vectors')]
    public function testItThrowsForVectorFormats(Format $format): void
    {
        $this->assertFalse((new ImagickBackend)->supports($format));

        $this->expectException(UnsupportedFormat::class);
        $this->expectExceptionMessage(sprintf("ImagickBackend can't write %s on this system.", strtoupper($format->name())));

        (new ImagickBackend)->draw(Raster::circle(), $format);
    }

    /**
     * @return array<string, array{Format}>
     */
    public static function formats(): array
    {
        return collect([new Png, new Jpeg, new Gif, new WebP, new Avif, new Tiff, new Bmp])->mapWithKeys(fn (Format $format) => [$format->name() => [$format]])->all();
    }

    /**
     * @return array<string, array{Format}>
     */
    public static function resolutions(): array
    {
        return collect([new Png(dpi: 300), new Jpeg(dpi: 300), new Tiff(dpi: 300)])->mapWithKeys(fn (Format $format) => [$format->name() => [$format]])->all();
    }

    /**
     * @return array<string, array{Format}>
     */
    public static function vectors(): array
    {
        return ['eps' => [new Eps], 'svg' => [new Svg]];
    }
}
