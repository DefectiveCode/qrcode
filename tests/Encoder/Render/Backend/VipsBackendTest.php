<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render\Backend;

use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Render\Eye;
use DefectiveCode\QrCode\Encoder\Render\Fill;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Encoder\Render\Path;
use DefectiveCode\QrCode\Encoder\Render\Stop;
use DefectiveCode\QrCode\Shared\Image\Bitmap;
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
use DefectiveCode\QrCode\Encoder\Render\Resolution;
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
use DefectiveCode\QrCode\Exceptions\UnsupportedFormat;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use DefectiveCode\QrCode\Encoder\Render\LinearGradient;
use DefectiveCode\QrCode\Encoder\Render\Backend\GdBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\VipsBackend;
use DefectiveCode\QrCode\Encoder\Render\ConnectedDotsModule;
use DefectiveCode\QrCode\Encoder\Render\Backend\ImagickBackend;
use DefectiveCode\QrCode\Encoder\Render\Formats\TiffCompression;

class VipsBackendTest extends TestCase
{
    #[Group('vips')]
    #[DataProviderExternal(Raster::class, 'sizes')]
    public function testItsModuleCentresMatchTheMatrix(int $version, int $size): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: $version));

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), Raster::centres(new VipsBackend, $matrix, new Style(size: $size, ignoreScanLimits: true)));
    }

    #[Group('vips')]
    #[DataProviderExternal(Raster::class, 'shapeSizes')]
    public function testItsShapedModuleCentresMatchTheMatrix(ModuleShape $shape, int $version, int $size): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: $version));

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), Raster::centres(new VipsBackend, $matrix, new Style(size: $size, module: $shape, ignoreScanLimits: true)));
    }

    #[Group('imagick')]
    #[Group('vips')]
    #[DataProviderExternal(Raster::class, 'sizes')]
    public function testItAgreesWithGdAndImagickAtEveryModuleCentre(int $version, int $size): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: $version));
        $style = new Style(size: $size, ignoreScanLimits: true);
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

    /**
     * @param  array{int, int, int}  $top
     * @param  array{int, int, int}  $bottom
     */
    #[Group('vips')]
    #[DataProvider('logos')]
    public function testItDrawsALogoUprightInItsBoxOverTheBackground(Logo $logo, array $top, array $bottom): void
    {
        $image = Raster::decode((new VipsBackend)->draw(new Canvas(210, 21, Color::hex('#fff4dc'), [new Layer((new Path)->rectangle(8, 8, 5, 5), $logo)]), new Png));

        $this->assertEqualsWithDelta([[255, 244, 220], $top, $bottom], [Raster::rgb($image, 50, 50), Raster::rgb($image, 105, 88), Raster::rgb($image, 105, 122)], 3);
    }

    #[Group('vips')]
    #[DataProviderExternal(Gradients::class, 'cases')]
    public function testItPaintsGradientsAtTheirAnalyticColour(Gradient $gradient): void
    {
        $this->assertLessThanOrEqual(Gradients::TOLERANCE, max(0.0, ...Gradients::deltas(new VipsBackend, $gradient)));
    }

    #[Group('vips')]
    #[DataProvider('images')]
    public function testItsImagePaintedModuleCentresMatchTheMatrix(ImagePaint $paint, Color $background): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: 7));

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), Raster::centres(new VipsBackend, $matrix, new Style(size: 400, fill: new Fill($paint, $background))));
    }

    #[Group('imagick')]
    #[Group('vips')]
    #[DataProvider('formats')]
    public function testItsModuleCentresMatchTheMatrixInEveryFormat(Format $format): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions);

        if (! (new VipsBackend)->supports($format)) {
            $this->markTestSkipped("libvips can't write {$format->name()} here.");
        }

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), Raster::centres(new VipsBackend, $matrix, new Style(size: 300), $format));
    }

    #[Group('vips')]
    public function testItCompositesAJointOfConnectedDotsOnceUnderATranslucentShapeGradient(): void
    {
        $ink = new Color(0, 0, 0, 128);
        $fill = new Fill(new LinearGradient([new Stop(0.0, $ink), new Stop(1.0, $ink)], space: Space::Shape), checkContrast: false);
        $canvas = (new Composer)->compose(Raster::pattern('##'), new Style(size: 420, margin: 0, module: new ConnectedDotsModule, fill: $fill));
        $image = Raster::image((new VipsBackend)->draw($canvas, new Png));
        $joint = Raster::rgb($image, 195, 190)[0];

        $this->assertEqualsWithDelta(127, $joint, 2);
        $this->assertEqualsWithDelta(Raster::rgb($image, 200, 190)[0], $joint, 2);
    }

    public function testItWritesSmallerPngsAtHigherCompression(): void
    {
        $this->assertLessThan(strlen((new VipsBackend)->draw(Raster::circle(), new Png(compression: 0))), strlen((new VipsBackend)->draw(Raster::circle(), new Png(compression: 9))));
    }

    #[Group('vips')]
    public function testItWritesSmallerJpegsAtLowerQuality(): void
    {
        $this->assertLessThan(strlen((new VipsBackend)->draw(Raster::circle(), new Jpeg(quality: 95))), strlen((new VipsBackend)->draw(Raster::circle(), new Jpeg(quality: 20))));
    }

    /**
     * @param  array<string, bool|float|int|string>  $expected
     */
    #[Group('vips')]
    #[DataProvider('saverOptions')]
    public function testItPassesTheSettingsToTheSaver(Format $format, array $expected): void
    {
        $backend = new class extends VipsBackend
        {
            /**
             * @return array<string, bool|float|int|string>
             */
            public function saver(Format $format): array
            {
                return $this->options($format);
            }
        };

        $this->assertSame($expected, $backend->saver($format));
    }

    /**
     * @return array<string, array{Format, array<string, bool|float|int|string>}>
     */
    public static function saverOptions(): array
    {
        return [
            'webp quality' => [new WebP(quality: 33), ['Q' => 33]],
            'avif quality and effort' => [new Avif(quality: 33, effort: 2), ['compression' => 'av1', 'Q' => 33, 'effort' => 2]],
            'gif dithering' => [new Gif(dither: true), ['dither' => 1.0]],
            'tiff LZW' => [new Tiff(TiffCompression::Lzw), ['compression' => 'lzw']],
        ];
    }

    #[Group('imagick')]
    #[Group('vips')]
    public function testItWritesLosslessWebPByDefault(): void
    {
        $this->assertSame(0, Raster::difference(Raster::decode((new VipsBackend)->draw(Raster::circle(), new Png)), Raster::decode((new VipsBackend)->draw(Raster::circle(), new WebP))));
    }

    #[Group('imagick')]
    #[Group('vips')]
    #[DataProvider('resolutions')]
    public function testItWritesTheDpi(Format&Resolution $format): void
    {
        $this->assertEqualsWithDelta([$format->dpi, $format->dpi], Raster::dpi((new VipsBackend)->draw(Raster::circle(), $format)), 1);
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
     * @return array<string, array{ImagePaint, Color}>
     */
    public static function images(): array
    {
        return [
            'texture, photo' => [ImagePaint::fromBytes(Raster::picture('photo')), Color::white()],
            'tinted texture, transparent logo on cream' => [ImagePaint::fromBytes(Raster::picture('transparent'), tint: true), Color::hex('#fff4dc')],
            'mosaic, gradient' => [ImagePaint::fromBytes(Raster::picture('gradient'), ImageStyle::Mosaic), Color::white()],
            'tinted mosaic, photo' => [ImagePaint::fromBytes(Raster::picture('photo'), ImageStyle::Mosaic, tint: true), Color::white()],
            'halftone, photo' => [ImagePaint::fromBytes(Raster::picture('photo'), ImageStyle::Halftone), Color::white()],
        ];
    }

    /**
     * @return array<string, array{Logo, array{int, int, int}, array{int, int, int}}>
     */
    public static function logos(): array
    {
        return [
            'two-tone png' => [Logo::fromBytes(self::halves(0x1B2A6B, 0xE5322D)), [27, 42, 107], [229, 50, 45]],
            'two-tone svg' => [
                Logo::fromSvg('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40"><rect width="40" height="20" fill="#1b2a6b"/><rect y="20" width="40" height="20" fill="#e5322d"/></svg>'),
                [27, 42, 107],
                [229, 50, 45],
            ],
            '50% alpha png' => [Logo::fromBytes(self::halves(0x40E5322D, 0x40E5322D)), [242, 148, 133], [242, 148, 133]],
        ];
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

    protected static function halves(int $top, int $bottom): string
    {
        $image = Bitmap::canvas(40);

        imagefilledrectangle($image, 0, 0, 39, 19, $top);
        imagefilledrectangle($image, 0, 20, 39, 39, $bottom);

        return Bitmap::png($image);
    }
}
