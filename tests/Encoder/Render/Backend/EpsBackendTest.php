<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render\Backend;

use GdImage;
use Symfony\Component\Process\Process;
use DefectiveCode\QrCode\Shared\Matrix;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Render\Eye;
use DefectiveCode\QrCode\Encoder\Render\Fill;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Encoder\Render\Path;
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
use DefectiveCode\QrCode\Encoder\Render\DotModule;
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
use DefectiveCode\QrCode\Encoder\Render\SquareModule;
use DefectiveCode\QrCode\Exceptions\UnsupportedPaint;
use DefectiveCode\QrCode\Exceptions\UnsupportedFormat;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use DefectiveCode\QrCode\Encoder\Render\Backend\EpsBackend;

class EpsBackendTest extends TestCase
{
    public function testItWritesAnEpsfHeaderSizedInPoints(): void
    {
        $eps = (new EpsBackend)->draw(Gradients::canvas(Gradients::cases()['3-stop linear 45°, Shape space'][0]), new Eps);
        $lines = explode("\n", $eps);

        $this->assertSame(['%!PS-Adobe-3.0 EPSF-3.0', '%%BoundingBox: 0 0 360 360', '%%LanguageLevel: 3', '%%EndComments', 'gsave', '0 360 translate 360 12 div dup neg scale', '0 0 12 12 rectclip'], array_slice($lines, 0, 7));
        $this->assertSame(['grestore', 'showpage', '%%EOF'], array_slice($lines, -3));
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

    public function testItDefinesEachDistinctImagePaintOnceAndDrawsItUnderAClip(): void
    {
        $texture = ImagePaint::fromBytes(Raster::picture('logo'));
        $mosaic = ImagePaint::fromBytes(Raster::picture('logo'), ImageStyle::Mosaic);
        $eps = (new EpsBackend)->draw(new Canvas(300, 12, Color::white(), [
            new Layer((new Path)->rectangle(2, 2, 2, 2), $texture),
            new Layer((new Path)->rectangle(6, 6, 2, 2), $texture),
            new Layer((new Path)->rectangle(8, 2, 2, 2), $mosaic),
        ], 1), new Eps);
        $lines = explode("\n", $eps);

        $this->assertSame(1, substr_count($eps, "\n/I0 [\n"));
        $this->assertSame(1, substr_count($eps, "\n/I1 [\n"));
        $this->assertSame(1, preg_match('/\n\/I0 \[\n([0-9a-f<>\n]+)\n\] def\n/', $eps, $match));
        $this->assertSame(array_fill(0, 256, 256 * 6), array_map(strlen(...), explode('><', str_replace("\n", '', trim($match[1] ?? '', '<>')))));
        $this->assertSame(1, substr_count($eps, "\n3 dict begin\n/I0 [\n"));
        $this->assertStringEndsWith("\ngrestore\nend\ngrestore\nshowpage\n%%EOF", $eps);
        $this->assertSame(2, substr_count($eps, "clip\n[10 0 0 10 1 1] concat\n/R 0 def\n256 256 8 [256 0 0 256 0 0] {I0 R get /R R 1 add def} false 3 colorimage\ngrestore"));
        $this->assertSame(1, substr_count($eps, "clip\n[10 0 0 10 1 1] concat\n/R 0 def\n10 10 8 [10 0 0 10 0 0] {I1 R get /R R 1 add def} false 3 colorimage\ngrestore"));
        $this->assertLessThanOrEqual(255, max(array_map(strlen(...), $lines)));
        $this->assertDoesNotMatchRegularExpression('/\beo(fill|clip)\b/', $eps);
    }

    public function testItWritesTheSameImageBytesOnEveryRunAndUnderACommaDecimalLocale(): void
    {
        $locale = (string) setlocale(LC_ALL, '0');
        $canvas = new Canvas(250, 12, Color::hex('#fff4dc'), [
            new Layer((new Path)->rectangle(1, 1, 10, 10), ImagePaint::fromBytes(Raster::picture('transparent'), tint: true)->light()),
            new Layer((new Path)->rectangle(2, 2, 3, 3), ImagePaint::fromBytes(Raster::picture('transparent'), tint: true)),
        ], 1);
        $expected = (new EpsBackend)->draw($canvas, new Eps);

        $this->assertSame($expected, (new EpsBackend)->draw($canvas, new Eps));
        $this->assertNotFalse(setlocale(LC_ALL, 'de_DE.UTF-8'));

        try {
            $eps = (new EpsBackend)->draw($canvas, new Eps);

            $this->assertSame('de_DE.UTF-8', setlocale(LC_NUMERIC, '0'));
        } finally {
            setlocale(LC_ALL, $locale);
        }

        $this->assertSame($expected, $eps);
    }

    public function testItSamplesALogoAtTwiceTheBoxsPointsUpToTheLogoSizeInsideAPrivateDictionary(): void
    {
        $logo = VipsBackendTest::logos()['two-tone png'][0];
        $canvas = new Canvas(210, 21, Color::white(), [new Layer((new Path)->rectangle(8, 8, 5, 5), $logo)]);
        $eps = (new EpsBackend)->draw($canvas, new Eps);
        $capped = (new EpsBackend)->draw(new Canvas(4000, 21, Color::white(), [new Layer((new Path)->rectangle(6.5, 8.5, 8, 4), $logo)]), new Eps);

        $this->assertSame($eps, (new EpsBackend)->draw($canvas, new Eps));
        $this->assertStringContainsString("\ngsave\n2 dict begin\n/L [\n<", $eps);
        $this->assertStringContainsString(">\n] def\n[5 0 0 5 8 8] concat\n/R 0 def\n100 100 8 [100 0 0 100 0 0] {L R get /R R 1 add def} false 3 colorimage\nend\ngrestore\ngrestore\nshowpage\n%%EOF", $eps);
        $this->assertStringContainsString("\n[8 0 0 4 6.5 8.5] concat\n/R 0 def\n1024 512 8 [1024 0 0 512 0 0] {L R get /R R 1 add def} false 3 colorimage\n", $capped);
        $this->assertLessThanOrEqual(255, max(array_map(strlen(...), [...explode("\n", $eps), ...explode("\n", $capped)])));
    }

    /**
     * @param  array{int, int, int}  $top
     * @param  array{int, int, int}  $bottom
     */
    #[Group('eps')]
    #[DataProviderExternal(VipsBackendTest::class, 'logos')]
    public function testItDrawsALogoUprightInItsBoxFlattenedOntoTheBackground(Logo $logo, array $top, array $bottom): void
    {
        $image = $this->rasterize((new EpsBackend)->draw(new Canvas(210, 21, Color::hex('#fff4dc'), [new Layer((new Path)->rectangle(8, 8, 5, 5), $logo)]), new Eps));

        $this->assertEqualsWithDelta([[255, 244, 220], $top, $bottom], [Raster::rgb($image, 50, 50), Raster::rgb($image, 105, 88), Raster::rgb($image, 105, 122)], 3);
    }

    #[Group('eps')]
    public function testItDrawsAnSvgLogoFromItsPngFallbackWithoutVips(): void
    {
        $logo = new OfflineLogo('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1 1"><rect width="1" height="1" fill="#0f0"/></svg>', true, fallback: VipsBackendTest::logos()['two-tone png'][0]->image);
        $eps = (new EpsBackend)->draw(new Canvas(210, 21, Color::hex('#fff4dc'), [new Layer((new Path)->rectangle(8, 8, 5, 5), $logo)]), new Eps);

        $this->assertEqualsWithDelta([[27, 42, 107], [229, 50, 45]], [Raster::rgb($this->rasterize($eps), 105, 88), Raster::rgb($this->rasterize($eps), 105, 122)], 3);
        $this->assertLessThanOrEqual(255, max(array_map(strlen(...), explode("\n", $eps))));
    }

    #[Group('eps')]
    public function testItCompositesTranslucentPaintsOverWhatLiesBeneathThem(): void
    {
        $image = $this->rasterize((new EpsBackend)->draw(new Canvas(100, 10, Color::white(), [
            new Layer((new Path)->rectangle(1, 1, 5, 5), new Color(255, 0, 0, 128)),
            new Layer((new Path)->rectangle(3, 3, 5, 5), new Color(0, 0, 255, 128)),
        ]), new Eps));

        $this->assertEqualsWithDelta(
            [[255, 127, 127], [127, 63, 191], [127, 127, 255], [255, 255, 255]],
            [Raster::rgb($image, 20, 20), Raster::rgb($image, 45, 45), Raster::rgb($image, 70, 70), Raster::rgb($image, 90, 10)],
            2,
        );
    }

    #[Group('eps')]
    public function testItsPointBoundingBoxIsNeverExceeded(): void
    {
        $eps = (new EpsBackend)->draw(new Canvas(300, 29, Color::white(), []), new Eps);

        $this->assertStringContainsString("\n0 300 translate 300 29 div dup neg scale\n0 0 29 29 rectclip\n", $eps);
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

    #[Group('eps')]
    #[DataProviderExternal(VipsBackendTest::class, 'images')]
    public function testItsImagePaintedModuleCentresMatchTheMatrix(ImagePaint $paint, Color $background): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: 7));

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), $this->centres($matrix, new Style(size: 400, fill: new Fill($paint, $background))));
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
        $png = (new Process(['gs', '-q', '-dSAFER', '-dBATCH', '-dNOPAUSE', '-dEPSCrop', '-sDEVICE=png16m', '-r72', '-sOutputFile=-', '-']))->setInput($eps)->mustRun()->getOutput();

        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $png);

        return Raster::image($png);
    }
}
