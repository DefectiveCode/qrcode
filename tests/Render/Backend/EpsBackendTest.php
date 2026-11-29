<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render\Backend;

use GdImage;
use DefectiveCode\QrCode\Matrix;
use DefectiveCode\QrCode\Render\Eye;
use DefectiveCode\QrCode\Render\Fill;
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
use DefectiveCode\QrCode\Render\DotModule;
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
use DefectiveCode\QrCode\Render\SquareModule;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Tests\Fixtures\Gradients;
use DefectiveCode\QrCode\Render\Backend\EpsBackend;
use DefectiveCode\QrCode\Exceptions\UnsupportedPaint;
use DefectiveCode\QrCode\Exceptions\UnsupportedFormat;
use PHPUnit\Framework\Attributes\DataProviderExternal;

class EpsBackendTest extends TestCase
{
    public function testItWritesAnEpsfHeaderSizedInPoints(): void
    {
        $eps = (new EpsBackend)->draw(Gradients::canvas(Gradients::cases()['3-stop linear 45°, Shape space'][0]), new Eps);
        $lines = explode("\n", $eps);

        $this->assertSame(['%!PS-Adobe-3.0 EPSF-3.0', '%%BoundingBox: 0 0 360 360', '%%LanguageLevel: 3', '%%EndComments', '0 360 translate 30 -30 scale'], array_slice($lines, 0, 5));
        $this->assertSame('%%EOF', array_last($lines));
        $this->assertLessThanOrEqual(255, max(array_map(strlen(...), $lines)));
        $this->assertDoesNotMatchRegularExpression('/\beo(fill|clip)\b/', $eps);
    }

    public function testItWritesTheSameBytesUnderACommaDecimalLocale(): void
    {
        $locale = (string) setlocale(LC_ALL, '0');
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: 2));
        $style = new Style(module: new DotModule, fill: new Fill(foreground: Gradients::cases()['radial, Symbol space'][0]));
        $expected = (new EpsBackend)->draw((new Composer)->compose($matrix, $style), new Eps);

        $this->assertNotFalse(setlocale(LC_ALL, 'de_DE.UTF-8'));

        try {
            $eps = (new EpsBackend)->draw((new Composer)->compose($matrix, $style), new Eps);

            $this->assertSame('de_DE.UTF-8', setlocale(LC_NUMERIC, '0'));
        } finally {
            setlocale(LC_ALL, $locale);
        }

        $this->assertSame($expected, $eps);
    }

    public function testItWritesOnlyEps(): void
    {
        $this->assertSame(
            ['svg' => false, 'png' => false, 'jpeg' => false, 'gif' => false, 'webp' => false, 'avif' => false, 'tiff' => false, 'bmp' => false, 'eps' => true],
            collect([new Svg, new Png, new Jpeg, new Gif, new WebP, new Avif, new Tiff, new Bmp, new Eps])->mapWithKeys(fn (Format $format) => [$format->name() => (new EpsBackend)->supports($format)])->all(),
        );

        $this->expectException(UnsupportedFormat::class);
        $this->expectExceptionMessage("EpsBackend can't write PNG on this system.");

        (new EpsBackend)->draw(Raster::circle(), new Png);
    }

    public function testItRejectsAPaintItCannotDraw(): void
    {
        $this->expectException(UnsupportedPaint::class);

        (new EpsBackend)->draw(new Canvas(300, 10, Color::white(), [new Layer((new Path)->rectangle(1, 1, 1, 1), new class implements Paint
        {
            public function colors(): array
            {
                return [];
            }
        })]), new Eps);
    }

    #[Group('eps')]
    #[DataProvider('modules')]
    public function testItsModuleCentresMatchTheMatrix(ModuleShape $shape): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: 7));

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), $this->centres($matrix, new Style(module: $shape)));
    }

    #[Group('eps')]
    #[DataProviderExternal(Raster::class, 'eyes')]
    public function testItDrawsEveryFrameAndBallAsARing(Eye $eye): void
    {
        $image = $this->rasterize((new EpsBackend)->draw(Raster::eye($eye), new Eps));

        $this->assertSame(Raster::EYE, collect(Raster::EYE_POINTS)->map(fn (array $point) => Raster::isDark($image, (int) ($point[0] * 30), (int) ($point[1] * 30)) ? '#' : '.')->implode(''));
    }

    #[Group('eps')]
    #[DataProviderExternal(Gradients::class, 'cases')]
    public function testItPaintsGradientsAtTheirAnalyticColour(Gradient $gradient): void
    {
        $image = $this->rasterize((new EpsBackend)->draw(Gradients::canvas($gradient), new Eps));

        $this->assertLessThanOrEqual(Gradients::TOLERANCE, max(0.0, ...Gradients::measure($image, $gradient)));
    }

    /**
     * @return array<string, array{ModuleShape}>
     */
    public static function modules(): array
    {
        return ['squares' => [new SquareModule], ...Raster::shapes()];
    }

    protected function centres(Matrix $matrix, Style $style): string
    {
        $canvas = (new Composer)->compose($matrix, $style);
        $image = $this->rasterize((new EpsBackend)->draw($canvas, new Eps));

        $this->assertSame([$style->size, $style->size], [imagesx($image), imagesy($image)]);

        return Raster::grid($matrix->size, fn (int $x, int $y) => Raster::isDark(
            $image,
            (int) (($x + $style->margin + 0.5) * $style->size / $canvas->extent),
            (int) (($y + $style->margin + 0.5) * $style->size / $canvas->extent),
        ));
    }

    protected function rasterize(string $eps): GdImage
    {
        $process = proc_open(['gs', '-q', '-dSAFER', '-dBATCH', '-dNOPAUSE', '-dEPSCrop', '-sDEVICE=png16m', '-r72', '-sOutputFile=-', '-'], [['pipe', 'r'], ['pipe', 'w'], ['file', '/dev/null', 'w']], $pipes);

        $this->assertIsResource($process);
        $this->assertSame(strlen($eps), fwrite($pipes[0], $eps));
        fclose($pipes[0]);
        $png = (string) stream_get_contents($pipes[1]);
        fclose($pipes[1]);

        $this->assertSame(0, proc_close($process));
        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $png);

        return Raster::image($png);
    }
}
