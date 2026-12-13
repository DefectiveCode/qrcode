<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render\Backend;

use Closure;
use GdImage;
use Throwable;
use DefectiveCode\QrCode\Shared\Matrix;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Render\Eye;
use DefectiveCode\QrCode\Encoder\Render\Fill;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Encoder\Render\Path;
use DefectiveCode\QrCode\Shared\Image\Bitmap;
use DefectiveCode\QrCode\Encoder\Render\Color;
use DefectiveCode\QrCode\Encoder\Render\Layer;
use DefectiveCode\QrCode\Encoder\Render\Paint;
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
use DefectiveCode\QrCode\Tests\Fixtures\OfflineLogo;
use DefectiveCode\QrCode\Encoder\Render\Formats\Avif;
use DefectiveCode\QrCode\Encoder\Render\Formats\Jpeg;
use DefectiveCode\QrCode\Encoder\Render\Formats\Tiff;
use DefectiveCode\QrCode\Encoder\Render\Formats\WebP;
use DefectiveCode\QrCode\Exceptions\UnsupportedPaint;
use DefectiveCode\QrCode\Exceptions\UnsupportedShape;
use DefectiveCode\QrCode\Exceptions\UnsupportedFormat;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use DefectiveCode\QrCode\Encoder\Render\TriangleModule;
use DefectiveCode\QrCode\Encoder\Render\Backend\GdBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\VipsBackend;

class GdBackendTest extends TestCase
{
    #[DataProviderExternal(Raster::class, 'sizes')]
    public function testItsModuleCentresMatchTheMatrix(int $version, int $size): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: $version));

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), Raster::centres(new GdBackend, $matrix, new Style(size: $size, ignoreScanLimits: true)));
    }

    #[DataProviderExternal(Raster::class, 'shapeSizes')]
    public function testItsShapedModuleCentresMatchTheMatrix(ModuleShape $shape, int $version, int $size): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: $version));

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), Raster::centres(new GdBackend, $matrix, new Style(size: $size, module: $shape, ignoreScanLimits: true)));
    }

    #[Group('vips')]
    #[DataProviderExternal(Raster::class, 'shapes')]
    public function testItInksOneShapedModuleLikeLibvips(ModuleShape $shape): void
    {
        $vips = Raster::meanInk(new VipsBackend, Raster::crop($shape, '#'));

        $this->assertEqualsWithDelta($vips, Raster::meanInk(new GdBackend, Raster::crop($shape, '#')), 0.045 * $vips);
    }

    #[Group('vips')]
    #[DataProviderExternal(Raster::class, 'joins')]
    public function testItInksJoinedShapedModulesLikeLibvips(ModuleShape $shape): void
    {
        $vips = Raster::meanInk(new VipsBackend, Raster::crop($shape, '##.', '#.#', '..#'));

        $this->assertEqualsWithDelta($vips, Raster::meanInk(new GdBackend, Raster::crop($shape, '##.', '#.#', '..#')), 0.045 * $vips);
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

    #[Group('vips')]
    public function testItInksATriangleToItsApexAndBaseAtTenPixelsPerModule(): void
    {
        $crop = Raster::crop(new TriangleModule, '#');
        $canvas = new Canvas(24, $crop->extent, $crop->background, $crop->layers);
        $vips = Raster::meanInk(new VipsBackend, $canvas);

        $this->assertEqualsWithDelta($vips, Raster::meanInk(new GdBackend, $canvas), 0.05 * $vips);
    }

    /**
     * @param  class-string<Throwable>  $exception
     */
    #[DataProvider('oversized')]
    public function testItRefusesARenderThatCannotFit(Canvas $canvas, Format $format, string $exception): void
    {
        $this->skipUnlessSupported($format);
        $limit = (string) ini_set('memory_limit', (string) (memory_get_usage(true) + 64 * 1024 * 1024));

        try {
            $this->expectException($exception);

            (new GdBackend)->draw($canvas, $format);
        } finally {
            ini_set('memory_limit', $limit);
        }
    }

    /**
     * @return array<string, array{Canvas, Format, class-string<Throwable>}>
     */
    public static function oversized(): array
    {
        return [
            'WebP past 16383 pixels' => [new Canvas(16384, 21, Color::white(), []), new WebP, UnsupportedFormat::class],
            'more memory than memory_limit leaves' => [new Canvas(12000, 21, Color::white(), []), new Png, UnsupportedFormat::class],
        ];
    }

    #[DataProvider('settings')]
    public function testItPassesTheSettingToTheEncoder(Format $format, Closure $encode): void
    {
        $this->skipUnlessSupported($format);
        $backend = new class extends GdBackend
        {
            public function raster(Canvas $canvas): GdImage
            {
                return $this->downscale($canvas);
            }
        };
        $canvas = (new Composer)->compose(self::matrix(), new Style(size: 120, fill: new Fill(Gradients::cases()['linear 45°, Symbol space'][0], checkContrast: false)));

        ob_start();
        $encode($backend->raster($canvas));

        $this->assertSame((string) ob_get_clean(), $backend->draw($canvas, $format));
    }

    /**
     * @return array<string, array{Format, Closure(GdImage): mixed}>
     */
    public static function settings(): array
    {
        return [
            'webp quality' => [new WebP(quality: 33), fn (GdImage $image) => imagewebp($image, null, 33)],
            'avif quality and effort' => [new Avif(quality: 33, effort: 2), fn (GdImage $image) => imageavif($image, null, 33, 7)],
        ];
    }

    public function testItDithersAGifOnlyWhenAsked(): void
    {
        $canvas = (new Composer)->compose(self::matrix(), new Style(size: 301, fill: new Fill(ImagePaint::fromBytes(Raster::picture('photo')))));

        $this->assertNotSame($this->draw($canvas, new Gif), $this->draw($canvas, new Gif(dither: true)));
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

    #[DataProvider('images')]
    public function testItPaintsEachImageStyleWithTheMatrixAtItsModuleCentres(ImageStyle $style, bool $tint): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: 7));

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), Raster::centres(new GdBackend, $matrix, new Style(size: 301, fill: new Fill(ImagePaint::fromBytes(Raster::picture('photo'), $style, tint: $tint)))));
    }

    public function testItLeavesTheCentresOfLightHalftoneCellsTransparent(): void
    {
        $matrix = (new PhpEncoder)->encode('hello', new EncodeOptions(version: 2));
        $paint = ImagePaint::fromBytes(Raster::picture('photo'), ImageStyle::Halftone);
        $style = new Style(size: $matrix->size * 20, margin: 0, fill: new Fill($paint, new Color(255, 255, 255, 0)));
        $image = Raster::image($this->draw((new Composer)->compose($matrix, $style), new Png));
        $ink = fn (int $x, int $y) => ((int) imagecolorat($image, $x * 20 + 10, $y * 20 + 10) >> 24) !== 127;

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), Raster::grid($matrix->size, $ink));
    }

    /**
     * @param  list<array{int, int, array{int, int, int}}>  $expected
     */
    #[DataProvider('logos')]
    public function testItStretchesALogoIntoItsBoxOverTheBackground(Logo $logo, array $expected): void
    {
        $image = Raster::image((new GdBackend)->draw(new Canvas(210, 21, Color::white(), [new Layer((new Path)->rectangle(8, 8, 5, 5), $logo)]), new Png));

        $this->assertEqualsWithDelta(array_column($expected, 2), array_map(fn (array $point) => Raster::rgb($image, $point[0], $point[1]), $expected), 3);
    }

    #[DataProvider('formats')]
    public function testItWritesEachFormatWithTheMatrixAtItsModuleCentres(Format $format): void
    {
        $matrix = self::matrix();

        $this->skipUnlessSupported($format);

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), Raster::centres(new GdBackend, $matrix, new Style(size: 301), $format));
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
        $this->assertSame(0, Raster::difference(Raster::image($this->draw(self::canvas(100), new Png)), Raster::image($this->draw(self::canvas(100), new WebP))));
    }

    public function testItKeepsAWhiteGifBackgroundUntinted(): void
    {
        [$red, $green, $blue] = Raster::rgb(Raster::image($this->draw(self::canvas(), new Gif)), 0, 0);

        $this->assertSame([$red, $red], [$green, $blue]);
        $this->assertGreaterThanOrEqual(254, $red);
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
     * @return array<string, array{ImageStyle, bool}>
     */
    public static function images(): array
    {
        return ['texture' => [ImageStyle::Texture, false], 'tinted texture' => [ImageStyle::Texture, true], 'mosaic' => [ImageStyle::Mosaic, false], 'tinted mosaic' => [ImageStyle::Mosaic, true], 'halftone' => [ImageStyle::Halftone, false]];
    }

    /**
     * @return array<string, array{Logo, list<array{int, int, array{int, int, int}}>}>
     */
    public static function logos(): array
    {
        return [
            'solid' => [self::logo(0xFF0000, 0xFF0000), [[105, 105, [255, 0, 0]], [70, 105, [255, 255, 255]], [140, 105, [255, 255, 255]], [105, 70, [255, 255, 255]], [105, 140, [255, 255, 255]]]],
            'two colours' => [self::logo(0xFF0000, 0x0000FF), [[90, 105, [255, 0, 0]], [120, 105, [0, 0, 255]]]],
            'half alpha' => [self::logo(0x40FF0000, 0x40FF0000), [[105, 105, [255, 128, 128]]]],
            'SVG through vips' => [Logo::fromSvg('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 2 2"><rect width="1" height="2" fill="#f00"/><rect x="1" width="1" height="2" fill="#00f"/></svg>'), [[90, 105, [255, 0, 0]], [120, 105, [0, 0, 255]]]],
            'SVG through its PNG fallback without vips' => [new OfflineLogo('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 2 2"><rect width="2" height="2" fill="#f00"/></svg>', true, fallback: self::logo(0x00FF00, 0x0000FF)->image), [[90, 105, [0, 255, 0]], [120, 105, [0, 0, 255]]]],
        ];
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

    protected static function logo(int $left, int $right): Logo
    {
        $image = Bitmap::canvas(100);

        imagefilledrectangle($image, 0, 0, 49, 99, $left);
        imagefilledrectangle($image, 50, 0, 99, 99, $right);

        return Logo::fromBytes(Bitmap::png($image));
    }

    protected static function canvas(int $size = 301): Canvas
    {
        return (new Composer)->compose(self::matrix(), new Style(size: $size));
    }

    protected function skipUnlessSupported(Format $format): void
    {
        if (! (new GdBackend)->supports($format)) {
            $this->markTestSkipped("GD can't write {$format->name()} here.");
        }
    }

    protected function draw(Canvas $canvas, Format $format): string
    {
        $this->skipUnlessSupported($format);

        return (new GdBackend)->draw($canvas, $format);
    }
}
