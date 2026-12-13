<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render\Backend;

use DOMElement;
use DOMDocument;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Render\Eye;
use DefectiveCode\QrCode\Encoder\Render\Fill;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Encoder\Render\Path;
use DefectiveCode\QrCode\Encoder\Render\Stop;
use DefectiveCode\QrCode\Encoder\Render\Color;
use DefectiveCode\QrCode\Encoder\Render\Layer;
use DefectiveCode\QrCode\Encoder\Render\Paint;
use DefectiveCode\QrCode\Encoder\Render\Space;
use DefectiveCode\QrCode\Encoder\Render\Style;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Encoder\Render\Canvas;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Encoder\Php\PhpEncoder;
use DefectiveCode\QrCode\Tests\Fixtures\SvgPath;
use DefectiveCode\QrCode\Encoder\Render\Composer;
use DefectiveCode\QrCode\Encoder\Render\Gradient;
use DefectiveCode\QrCode\Tests\Fixtures\Gradients;
use DefectiveCode\QrCode\Encoder\Render\ImagePaint;
use DefectiveCode\QrCode\Encoder\Render\ImageStyle;
use DefectiveCode\QrCode\Encoder\Render\Formats\Png;
use DefectiveCode\QrCode\Encoder\Render\Formats\Svg;
use DefectiveCode\QrCode\Encoder\Render\ModuleShape;
use DefectiveCode\QrCode\Exceptions\UnsupportedPaint;
use DefectiveCode\QrCode\Exceptions\UnsupportedFormat;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use DefectiveCode\QrCode\Encoder\Render\LinearGradient;
use DefectiveCode\QrCode\Encoder\Render\RadialGradient;
use DefectiveCode\QrCode\Encoder\Render\Backend\SvgBackend;

class SvgBackendTest extends TestCase
{
    public function testItWritesTheCanvasInModuleUnits(): void
    {
        $canvas = new Canvas(300, 10, Color::white(), [
            new Layer((new Path)->rectangle(1, 2, 3, 1)->move(0.5, 1.25)->curve(1.125, 2, 3, 4, 5.5, 6)->close(), new Color(255, 0, 16, 128)),
        ]);

        $this->assertSame(
            '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="300" viewBox="0 0 10 10"><rect width="100%" height="100%" fill="#ffffff" fill-opacity="1"/><path d="M1 2L4 2L4 3L1 3ZM0.5 1.25C1.125 2 3 4 5.5 6Z" fill="#ff0010" fill-opacity="0.502"/></svg>',
            (new SvgBackend)->draw($canvas, new Svg),
        );
    }

    #[DataProvider('versions')]
    public function testItsPathsRasterizeBackToTheMatrix(int $version): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: $version));
        $style = new Style(ignoreScanLimits: true);
        $paths = collect(SvgPath::all((new SvgBackend)->draw((new Composer)->compose($matrix, $style), new Svg)));

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), SvgPath::rasterize($paths, $style->margin, $matrix->size));
    }

    #[DataProviderExternal(Raster::class, 'shapes')]
    public function testItsShapedPathsRasterizeBackToTheMatrix(ModuleShape $shape): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: 7));
        $style = new Style(module: $shape);
        $paths = collect(SvgPath::all((new SvgBackend)->draw((new Composer)->compose($matrix, $style), new Svg)));

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), SvgPath::rasterize($paths, $style->margin, $matrix->size));
    }

    public function testItDrawsTheCurveOfACircle(): void
    {
        $path = SvgPath::all((new SvgBackend)->draw(Raster::circle(), new Svg))[0];

        $this->assertTrue($path->contains(Raster::INSIDE, Raster::INSIDE));
        $this->assertFalse($path->contains(Raster::OUTSIDE, Raster::OUTSIDE));
    }

    #[DataProviderExternal(Raster::class, 'drawable')]
    public function testItFillsHoleContractShapes(Path $path, string $expected): void
    {
        $svg = SvgPath::all((new SvgBackend)->draw(Raster::shape($path), new Svg))[0];

        $this->assertSame($expected, collect(Raster::POINTS)->map(fn (array $point) => $svg->contains($point[0], $point[1]) ? '#' : '.')->implode(''));
    }

    #[DataProviderExternal(Raster::class, 'eyes')]
    public function testItDrawsEveryFrameAndBallAsARing(Eye $eye): void
    {
        $paths = collect(SvgPath::all((new SvgBackend)->draw(Raster::eye($eye), new Svg)));

        $this->assertSame(Raster::EYE, collect(Raster::EYE_POINTS)->map(fn (array $point) => $paths->contains(fn (SvgPath $path) => $path->contains($point[0], $point[1])) ? '#' : '.')->implode(''));
    }

    public function testItRejectsAPaintItCannotDraw(): void
    {
        $this->expectException(UnsupportedPaint::class);

        (new SvgBackend)->draw(new Canvas(300, 10, Color::white(), [new Layer((new Path)->rectangle(1, 1, 1, 1), new class implements Paint
        {
            public function colors(): array
            {
                return [];
            }
        })]), new Svg);
    }

    #[DataProvider('logos')]
    public function testItDrawsALogoAsOneImageStretchedIntoItsBox(Logo $logo, string $type): void
    {
        $document = $this->document((new SvgBackend)->draw(new Canvas(210, 21, Color::white(), [new Layer((new Path)->rectangle(7.5, 8.25, 6, 4.5), $logo)]), new Svg));
        $images = $document->getElementsByTagName('image');
        [$header, $payload] = explode(',', $images->item(0)?->getAttribute('href') ?? '', 2) + ['', ''];

        $this->assertCount(1, $images);
        $this->assertSame(['x' => '7.5', 'y' => '8.25', 'width' => '6', 'height' => '4.5', 'preserveAspectRatio' => 'none'], $this->attributes($images->item(0), ['x', 'y', 'width', 'height', 'preserveAspectRatio']));
        $this->assertSame($type, $header);
        $this->assertSame($logo->image, base64_decode($payload, true));
        $this->assertCount(0, $document->getElementsByTagName('defs'));
        $this->assertCount(0, $document->getElementsByTagName('path'));
    }

    public function testItEmbedsATranslucentPngLogoWithItsAlpha(): void
    {
        $logo = VipsBackendTest::logos()['50% alpha png'][0];
        $document = $this->document((new SvgBackend)->draw(new Canvas(210, 21, Color::white(), [new Layer((new Path)->rectangle(8, 8, 5, 5), $logo)]), new Svg));
        $image = Raster::image((string) base64_decode(explode(',', $document->getElementsByTagName('image')->item(0)?->getAttribute('href') ?? '', 2)[1] ?? ''));

        $this->assertSame(['red' => 229, 'green' => 50, 'blue' => 45, 'alpha' => 64], imagecolorsforindex($image, (int) imagecolorat($image, 20, 20)));
    }

    public function testItThrowsForAnyFormatButSvg(): void
    {
        $this->assertFalse((new SvgBackend)->supports(new Png));

        $this->expectException(UnsupportedFormat::class);
        $this->expectExceptionMessage("SvgBackend can't write PNG on this system.");

        (new SvgBackend)->draw(Raster::circle(), new Png);
    }

    public function testItDefinesEachDistinctGradientOnceAndReferencesItById(): void
    {
        $canvas = new Canvas(300, 10, Color::white(), [
            new Layer((new Path)->rectangle(1, 1, 2, 2), new LinearGradient(self::stops(), 90.0)),
            new Layer((new Path)->rectangle(4, 4, 2, 2), new LinearGradient(self::stops(), 90.0)),
            new Layer((new Path)->rectangle(7, 7, 2, 2), new RadialGradient(self::stops())),
        ]);
        $document = $this->document((new SvgBackend)->draw($canvas, new Svg));
        $ids = collect([...$document->getElementsByTagName('linearGradient'), ...$document->getElementsByTagName('radialGradient')])
            ->map(fn (DOMElement $gradient) => $gradient->getAttribute('id'));

        $this->assertCount(2, $ids);
        $this->assertSame(
            ["url(#{$ids[0]})", "url(#{$ids[0]})", "url(#{$ids[1]})"],
            collect($document->getElementsByTagName('path'))->map(fn (DOMElement $path) => $path->getAttribute('fill'))->all(),
        );
    }

    public function testItNamesDefinitionsByWhatTheyDraw(): void
    {
        $gradient = new LinearGradient(self::stops(), 90.0);
        $this->assertSame(
            ['gradient-9865ea0a1265d114', 'gradient-9865ea0a1265d114', 'gradient-892b6177cddce3f3', 'gradient-4873c22488b5bd3e'],
            [$this->gradientId($gradient, 29, 4), $this->gradientId($gradient, 29, 4), $this->gradientId($gradient, 45, 4), $this->gradientId($gradient, 29, 2)],
        );
    }

    public function testItDefinesEachDistinctImagePaintOnceAsAPatternOfItsTexture(): void
    {
        $texture = ImagePaint::fromBytes(Raster::picture('logo'));
        $mosaic = ImagePaint::fromBytes(Raster::picture('logo'), ImageStyle::Mosaic);
        $canvas = new Canvas(300, 12, Color::white(), [
            new Layer((new Path)->rectangle(2, 2, 2, 2), $texture),
            new Layer((new Path)->rectangle(6, 6, 2, 2), $texture),
            new Layer((new Path)->rectangle(4, 2, 2, 2), clone $texture),
            new Layer((new Path)->rectangle(8, 2, 2, 2), $mosaic),
        ], 1);
        $backend = new class extends SvgBackend
        {
            public int $patterns = 0;

            protected function pattern(ImagePaint $paint, Canvas $canvas): array
            {
                $this->patterns++;

                return parent::pattern($paint, $canvas);
            }
        };
        $document = $this->document($backend->draw($canvas, new Svg));
        $ids = collect($document->getElementsByTagName('pattern'))->map(fn (DOMElement $pattern) => $pattern->getAttribute('id'))->all();
        $this->assertSame(3, $backend->patterns);
        $this->assertCount(2, array_unique($ids));
        $this->assertSame($ids, preg_grep('/^image-[0-9a-f]{16}$/', $ids));
        $images = collect($document->getElementsByTagName('image'));
        $sources = $images->map(fn (DOMElement $image) => explode(',', $image->getAttribute('href'), 2));

        $this->assertSame(
            [[$ids[0], 'userSpaceOnUse', '1', '1', '10', '10'], [$ids[1], 'userSpaceOnUse', '1', '1', '10', '10']],
            collect($document->getElementsByTagName('pattern'))->map(fn (DOMElement $pattern) => array_values($this->attributes($pattern, ['id', 'patternUnits', 'x', 'y', 'width', 'height'])))->all(),
        );
        $this->assertSame(
            [['10', '10', 'none', ''], ['10', '10', 'none', 'pixelated']],
            $images->map(fn (DOMElement $image) => array_values($this->attributes($image, ['width', 'height', 'preserveAspectRatio', 'image-rendering'])))->all(),
        );
        $this->assertSame(['data:image/png;base64', 'data:image/png;base64'], $sources->map(fn (array $source) => $source[0])->all());
        $this->assertSame([[256, 256], [80, 80]], $sources->map(fn (array $source) => array_slice((array) getimagesizefromstring(base64_decode($source[1] ?? '')), 0, 2))->all());
        $this->assertSame(["url(#{$ids[0]})", "url(#{$ids[0]})", "url(#{$ids[0]})", "url(#{$ids[1]})"], collect($document->getElementsByTagName('path'))->map(fn (DOMElement $path) => $path->getAttribute('fill'))->all());
    }

    /**
     * @param  array<string, string>  $expected
     */
    #[DataProvider('symbolGradients')]
    public function testItSpansSymbolGradientsAcrossTheMatrixInsideTheMargin(Gradient $gradient, string $tag, array $expected): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: 1));
        $document = $this->document((new SvgBackend)->draw((new Composer)->compose($matrix, new Style(margin: 2, fill: new Fill(foreground: $gradient))), new Svg));
        $definitions = $document->getElementsByTagName($tag);

        $this->assertCount(1, $definitions);
        $this->assertSame($expected, $this->attributes($definitions->item(0), array_keys($expected)));
        $this->assertCount(7, $document->getElementsByTagName('path'));
    }

    public function testItWritesOnePathPerShapeWithItsHolesForShapeGradients(): void
    {
        $gradient = new LinearGradient([new Stop(0.0, Color::hex('#ff0000')), new Stop(0.3, Color::hex('#00a000')), new Stop(1.0, Color::hex('#0000ff'))], 45.0, Space::Shape);
        $document = $this->document((new SvgBackend)->draw(Gradients::canvas($gradient), new Svg));
        $definition = $document->getElementsByTagName('linearGradient')->item(0);

        $this->assertSame(['gradientUnits' => 'objectBoundingBox', 'x1' => '0', 'y1' => '0', 'x2' => '1', 'y2' => '1'], $this->attributes($definition, ['gradientUnits', 'x1', 'y1', 'x2', 'y2']));
        $this->assertSame(
            [['0', '#ff0000', '1'], ['0.3', '#00a000', '1'], ['1', '#0000ff', '1']],
            collect($document->getElementsByTagName('stop'))->map(fn (DOMElement $stop) => array_values($this->attributes($stop, ['offset', 'stop-color', 'stop-opacity'])))->all(),
        );
        $this->assertSame(
            ['M1 1L5 1L5 5L1 5Z', 'M6 2L11 2L11 11L6 11ZM8 7.5L8 8.5L9 8.5L9 7.5Z'],
            collect($document->getElementsByTagName('path'))->map(fn (DOMElement $path) => $path->getAttribute('d'))->all(),
        );
    }

    public function testItWritesTheOpacityOfTranslucentStops(): void
    {
        $gradient = Gradients::cases()['translucent linear 0°, Symbol space'][0];
        $document = $this->document((new SvgBackend)->draw(Gradients::canvas($gradient), new Svg));

        $this->assertSame(
            [['#000080', '1'], ['#000080', '0.502']],
            collect($document->getElementsByTagName('stop'))->map(fn (DOMElement $stop) => array_values($this->attributes($stop, ['stop-color', 'stop-opacity'])))->all(),
        );
    }

    /**
     * @return array<string, array{Gradient, string, array<string, string>}>
     */
    public static function symbolGradients(): array
    {
        return [
            'linear 90°' => [new LinearGradient(self::stops(), 90.0), 'linearGradient', ['gradientUnits' => 'userSpaceOnUse', 'x1' => '12.5', 'y1' => '2', 'x2' => '12.5', 'y2' => '23']],
            'radial' => [new RadialGradient(self::stops(), 0.4, 0.35, 0.6), 'radialGradient', ['gradientUnits' => 'userSpaceOnUse', 'cx' => '10.4', 'cy' => '9.35', 'r' => '12.6']],
        ];
    }

    /**
     * @return array<string, array{Logo, string}>
     */
    public static function logos(): array
    {
        $logos = VipsBackendTest::logos();

        return [
            'png' => [$logos['two-tone png'][0], 'data:image/png;base64'],
            'svg' => [$logos['two-tone svg'][0], 'data:image/svg+xml;base64'],
        ];
    }

    /**
     * @return array<string, array{int}>
     */
    public static function versions(): array
    {
        return ['v1' => [1], 'v7' => [7], 'v40' => [40]];
    }

    /**
     * @return list<Stop>
     */
    protected static function stops(): array
    {
        return [new Stop(0.0, Color::hex('#ff0000')), new Stop(1.0, Color::hex('#0000ff'))];
    }

    /**
     * @param  int<1, max>  $extent
     * @param  int<0, max>  $margin
     */
    protected function gradientId(Gradient $gradient, int $extent, int $margin): ?string
    {
        $canvas = new Canvas(300, $extent, Color::white(), [new Layer((new Path)->rectangle(1, 1, 2, 2), $gradient)], $margin);

        return $this->document((new SvgBackend)->draw($canvas, new Svg))->getElementsByTagName('linearGradient')->item(0)?->getAttribute('id');
    }

    protected function document(string $svg): DOMDocument
    {
        $document = new DOMDocument;

        $this->assertTrue($document->loadXML($svg));

        return $document;
    }

    /**
     * @param  list<string>  $names
     * @return array<string, string>
     */
    protected function attributes(?DOMElement $element, array $names): array
    {
        $this->assertInstanceOf(DOMElement::class, $element);

        return collect($names)->mapWithKeys(fn (string $name) => [$name => $element->getAttribute($name)])->all();
    }
}
