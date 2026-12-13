<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render;

use Closure;
use Jcupitt\Vips\Image;
use Symfony\Component\Process\Process;
use DefectiveCode\QrCode\Shared\Matrix;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Render\Fill;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Encoder\Render\Stop;
use DefectiveCode\QrCode\Encoder\Render\Color;
use DefectiveCode\QrCode\Encoder\Render\Space;
use DefectiveCode\QrCode\Encoder\Render\Style;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Decoder\DecoderDriver;
use DefectiveCode\QrCode\Tests\Fixtures\Corpus;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Encoder\Render\Composer;
use DefectiveCode\QrCode\Encoder\Render\ImagePaint;
use DefectiveCode\QrCode\Encoder\Render\ImageStyle;
use DefectiveCode\QrCode\Encoder\Render\Formats\Eps;
use DefectiveCode\QrCode\Encoder\Render\Formats\Png;
use DefectiveCode\QrCode\Encoder\Render\Formats\Svg;
use DefectiveCode\QrCode\Encoder\Render\ModuleShape;
use DefectiveCode\QrCode\Encoder\Render\SquareModule;
use DefectiveCode\QrCode\Encoder\Render\ImageRenderer;
use DefectiveCode\QrCode\Exceptions\ScanLimitExceeded;
use DefectiveCode\QrCode\Encoder\Render\LinearGradient;
use DefectiveCode\QrCode\Encoder\Render\Backend\GdBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\EpsBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\SvgBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\VipsBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\ImagickBackend;

#[Group('scan-limits')]
class ScanLimitMatrixTest extends TestCase
{
    protected const string TEXT = 'https://defectivecode.com/qr';

    protected const int PIXELS = 5;

    /**
     * @param  Closure(): array{Fill, ?Logo}  $paint
     * @param  Closure(Matrix, Style): string  $engine
     */
    #[Group('native')]
    #[Group('vips')]
    #[DataProvider('renders')]
    public function testItDecodesACodeAtItsScanLimit(ModuleShape $shape, Closure $paint, Closure $engine): void
    {
        [$version, $style] = $this->atLimit($shape, $paint);
        $matrix = $this->matrix($version, $style);
        $sized = new Style(($matrix->size + $style->margin * 2) * self::PIXELS, module: $shape, fill: $style->fill, logo: $style->logo);

        $this->assertSame(self::TEXT, Corpus::decoder(DecoderDriver::Native)->read($engine($matrix, $sized))->text);
    }

    /**
     * @param  Closure(): array{Fill, ?Logo}  $paint
     */
    #[DataProvider('styles')]
    public function testItThrowsOneVersionAboveItsScanLimitUnlessLimitsAreIgnored(ModuleShape $shape, Closure $paint): void
    {
        [$version, $style] = $this->atLimit($shape, $paint);
        $composer = new Composer;

        $composer->check($this->matrix($version, $style), $style);

        if ($version === 40) {
            $this->assertSame(40, $composer->maximumVersion($style));

            return;
        }

        $above = $this->matrix($version + 1, $style);

        $composer->check($above, new Style(module: $shape, fill: $style->fill, logo: $style->logo, ignoreScanLimits: true));

        $this->expectException(ScanLimitExceeded::class);

        $composer->check($above, $style);
    }

    /**
     * @return iterable<string, array{ModuleShape, Closure(): array{Fill, ?Logo}}>
     */
    public static function styles(): iterable
    {
        $navy = Color::hex('#1e3a8a');
        $stops = [new Stop(0.0, $navy), new Stop(1.0, Color::hex('#7c2d12'))];
        $image = fn (ImageStyle $style, bool $tint = false) => fn () => [new Fill(ImagePaint::fromBytes(Raster::picture('photo'), $style, tint: $tint)), null];
        $paints = [
            'black' => fn () => [new Fill, null],
            'colour' => fn () => [new Fill($navy), null],
            'symbol gradient' => fn () => [new Fill(new LinearGradient($stops, 45)), null],
            'shape gradient' => fn () => [new Fill(new LinearGradient($stops, 45, Space::Shape)), null],
            'texture' => $image(ImageStyle::Texture),
            'tinted texture' => $image(ImageStyle::Texture, true),
            'mosaic' => $image(ImageStyle::Mosaic),
            'tinted mosaic' => $image(ImageStyle::Mosaic, true),
            'logo' => fn () => [new Fill, Logo::fromBytes(Raster::picture('logo'))],
        ];

        foreach (['squares' => [new SquareModule], ...Raster::shapes()] as $name => [$shape]) {
            foreach ($paints as $kind => $paint) {
                yield "{$name}, {$kind}" => [$shape, $paint];
            }
        }

        yield 'squares, halftone' => [new SquareModule, $image(ImageStyle::Halftone)];
    }

    /**
     * @return iterable<string, array{ModuleShape, Closure(): array{Fill, ?Logo}, Closure(Matrix, Style): string}>
     */
    public static function renders(): iterable
    {
        $engines = [
            'SVG' => fn (Matrix $matrix, Style $style) => Image::newFromBuffer((new ImageRenderer(new SvgBackend, new Svg))->render($matrix, $style))->writeToBuffer('.png'),
            'libvips' => fn (Matrix $matrix, Style $style) => (new ImageRenderer(new VipsBackend, new Png))->render($matrix, $style),
            'Imagick' => fn (Matrix $matrix, Style $style) => (new ImageRenderer(new ImagickBackend, new Png))->render($matrix, $style),
            'GD' => fn (Matrix $matrix, Style $style) => (new ImageRenderer(new GdBackend, new Png))->render($matrix, $style),
            'EPS' => fn (Matrix $matrix, Style $style) => (new Process(['gs', '-q', '-dSAFER', '-dBATCH', '-dNOPAUSE', '-dEPSCrop', '-sDEVICE=png16m', '-r72', '-sOutputFile=-', '-']))
                ->setInput((new ImageRenderer(new EpsBackend, new Eps))->render($matrix, $style))
                ->mustRun()
                ->getOutput(),
        ];

        foreach (self::styles() as $name => [$shape, $paint]) {
            foreach ($engines as $engine => $render) {
                yield "{$name}, {$engine}" => [$shape, $paint, $render];
            }
        }
    }

    /**
     * @param  Closure(): array{Fill, ?Logo}  $paint
     * @return array{int, Style}
     */
    protected function atLimit(ModuleShape $shape, Closure $paint): array
    {
        [$fill, $logo] = $paint();
        $style = new Style(module: $shape, fill: $fill, logo: $logo);
        $maximum = (new Composer)->maximumVersion($style);

        return [$fill->foreground instanceof ImagePaint && $fill->foreground->style === ImageStyle::Halftone ? min($maximum, Composer::HALFTONE_CAP) : $maximum, $style];
    }

    protected function matrix(int $version, Style $style): Matrix
    {
        return Corpus::matrix(self::TEXT, $style->logo === null ? ErrorCorrection::Medium : ErrorCorrection::High, $version);
    }
}
