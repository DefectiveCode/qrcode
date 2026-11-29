<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render;

use DefectiveCode\QrCode\Shared\Matrix;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\DataTypes\Brand;
use DefectiveCode\QrCode\Shared\ModuleType;
use DefectiveCode\QrCode\Encoder\Render\Eye;
use DefectiveCode\QrCode\Encoder\Render\Fill;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Encoder\Render\Path;
use DefectiveCode\QrCode\Encoder\Render\Color;
use DefectiveCode\QrCode\Encoder\Render\Layer;
use DefectiveCode\QrCode\Encoder\Render\Style;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\DataTypes\SwissQrBill;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Encoder\Php\PhpEncoder;
use DefectiveCode\QrCode\Encoder\Render\EyeBall;
use DefectiveCode\QrCode\Encoder\Render\EyeFill;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Tests\Fixtures\SvgPath;
use DefectiveCode\QrCode\Encoder\Render\Composer;
use DefectiveCode\QrCode\Encoder\Render\Knockout;
use DefectiveCode\QrCode\Encoder\Render\DotModule;
use DefectiveCode\QrCode\Encoder\Render\ImagePaint;
use DefectiveCode\QrCode\Encoder\Render\ImageStyle;
use DefectiveCode\QrCode\Encoder\Render\LeafModule;
use DefectiveCode\QrCode\Encoder\Render\ModuleGrid;
use DefectiveCode\QrCode\Encoder\Render\ModuleShape;
use DefectiveCode\QrCode\Encoder\Render\SquareModule;
use DefectiveCode\QrCode\Exceptions\UnsupportedShape;
use DefectiveCode\QrCode\Encoder\Render\DiamondModule;
use DefectiveCode\QrCode\Exceptions\ScanLimitExceeded;
use DefectiveCode\QrCode\Encoder\Render\VariedDotsModule;

class ComposerTest extends TestCase
{
    public function testItSizesTheCanvasFromTheStyle(): void
    {
        $canvas = (new Composer)->compose($this->matrix(1), new Style(size: 500, margin: 2));

        $this->assertSame(500, $canvas->size);
        $this->assertSame(25, $canvas->extent);
        $this->assertEquals(Color::white(), $canvas->background);
        $this->assertCount(7, $canvas->layers);
        $this->assertContainsOnlyInstancesOf(Color::class, collect($canvas->layers)->map(fn (Layer $layer) => $layer->paint)->all());
    }

    #[DataProvider('versions')]
    public function testItsLayersRasterizeBackToTheMatrix(int $version): void
    {
        $matrix = $this->matrix($version);
        $style = new Style(ignoreScanLimits: true);
        $paths = collect((new Composer)->compose($matrix, $style)->layers)->map(fn (Layer $layer) => SvgPath::of($layer->path));

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), SvgPath::rasterize($paths, $style->margin, $matrix->size));
    }

    public function testItTurnsEachEyeToFaceItsCorner(): void
    {
        $matrix = $this->matrix(1);
        $style = new Style(eye: new Eye(ball: new class implements EyeBall
        {
            public function path(): Path
            {
                return (new Path)->rectangle(2, 2, 3, 1)->rectangle(2, 3, 1, 1);
            }
        }));
        $paths = collect((new Composer)->compose($matrix, $style)->layers)->map(fn (Layer $layer) => SvgPath::of($layer->path));
        $eye = fn (int $left, int $top) => Raster::grid(7, fn (int $x, int $y) => $paths->contains(fn (SvgPath $path) => $path->contains($left + $x + $style->margin + 0.5, $top + $y + $style->margin + 0.5)));

        $this->assertSame("#######\n#.....#\n#.###.#\n#.#...#\n#.....#\n#.....#\n#######", $eye(0, 0));
        $this->assertSame("#######\n#.....#\n#..##.#\n#...#.#\n#...#.#\n#.....#\n#######", $eye($matrix->size - 7, 0));
        $this->assertSame("#######\n#.....#\n#.#...#\n#.#...#\n#.##..#\n#.....#\n#######", $eye(0, $matrix->size - 7));
    }

    public function testItPaintsEveryEyeWithTheForegroundByDefault(): void
    {
        $paints = collect((new Composer)->compose($this->matrix(1), new Style)->layers)->map(fn (Layer $layer) => $layer->paint);

        $this->assertEquals(array_fill(0, 7, Color::black()), $paints->all());
    }

    public function testItPaintsEachEyeFrameAndBallWithItsResolvedPaint(): void
    {
        $fill = new Fill(
            foreground: Color::black(),
            eye: new EyeFill(frame: Color::hex('#1e3a8a')),
            topRight: new EyeFill(ball: Color::hex('#b91c1c')),
            bottomLeft: new EyeFill(frame: Color::hex('#166534')),
        );
        $paints = collect((new Composer)->compose($this->matrix(1), new Style(fill: $fill))->layers)->skip(1)->map(fn (Layer $layer) => $layer->paint)->values();

        $this->assertEquals([
            Color::hex('#1e3a8a'), Color::black(),
            Color::hex('#1e3a8a'), Color::hex('#b91c1c'),
            Color::hex('#166534'), Color::black(),
        ], $paints->all());
    }

    #[DataProvider('textured')]
    public function testItKeepsTheModuleLayerForTextureAndMosaic(ImageStyle $imageStyle): void
    {
        $matrix = $this->matrix(7);
        $paint = new ImagePaint(Raster::picture('logo'), $imageStyle);
        $layers = (new Composer)->compose($matrix, new Style(fill: new Fill($paint)))->layers;

        $this->assertCount(7, $layers);
        $this->assertEquals((new Composer)->compose($matrix, new Style)->layers[0]->path, $layers[0]->path);
        $this->assertSame($paint, $layers[0]->paint);
    }

    #[DataProvider('textured')]
    public function testItAddsOnlyTheLightDataLayerWhenTinted(ImageStyle $imageStyle): void
    {
        $matrix = $this->matrix(7);
        $paint = new ImagePaint(Raster::picture('logo'), $imageStyle, tint: true);
        $style = new Style(fill: new Fill($paint));
        $layers = (new Composer)->compose($matrix, $style)->layers;

        $this->assertCount(8, $layers);
        $this->assertEquals($paint->light(), $layers[0]->paint);
        $this->assertSame($this->modules($matrix, false), SvgPath::rasterize(collect([SvgPath::of($layers[0]->path)]), $style->margin, $matrix->size));
        $this->assertEquals((new Composer)->compose($matrix, new Style)->layers[0]->path, $layers[1]->path);
        $this->assertSame($paint, $layers[1]->paint);
    }

    public function testItComposesHalftoneFromImageSurroundsAndPureHalfCentres(): void
    {
        $matrix = $this->matrix(2);
        $paint = new ImagePaint(Raster::picture('logo'), ImageStyle::Halftone);
        $style = new Style(fill: new Fill($paint, Color::hex('#fffbeb')));
        $layers = (new Composer)->compose($matrix, $style)->layers;
        [$light, $dark, $black, $background] = array_map(fn (Layer $layer) => SvgPath::of($layer->path), array_slice($layers, 0, 4));
        $sample = fn (SvgPath $path, float $x, float $y) => Raster::grid($matrix->size, fn (int $column, int $row) => $path->contains($column + $style->margin + $x, $row + $style->margin + $y));
        $empty = Raster::grid($matrix->size, fn () => false);

        $this->assertEquals([$paint->light(), $paint, Color::black(), Color::hex('#fffbeb'), ...array_fill(0, 6, $paint)], array_map(fn (Layer $layer) => $layer->paint, $layers));
        $this->assertSame($this->modules($matrix, false), $sample($light, 0.1, 0.9));
        $this->assertSame($this->modules($matrix, true), $sample($dark, 0.1, 0.9));
        $this->assertSame([$this->modules($matrix, true), $this->modules($matrix, true), $empty, $empty], [$sample($black, 0.3, 0.3), $sample($black, 0.7, 0.7), $sample($black, 0.2, 0.5), $sample($black, 0.5, 0.8)]);
        $this->assertSame([$this->modules($matrix, false), $this->modules($matrix, false), $empty, $empty], [$sample($background, 0.3, 0.7), $sample($background, 0.7, 0.3), $sample($background, 0.8, 0.5), $sample($background, 0.5, 0.2)]);
    }

    public function testItRejectsHalftoneAboveTheCap(): void
    {
        $paint = new ImagePaint(Raster::picture('logo'), ImageStyle::Halftone);

        $this->assertCount(10, (new Composer)->compose($this->matrix(Composer::HALFTONE_CAP), new Style(fill: new Fill($paint)))->layers);

        $this->expectException(ScanLimitExceeded::class);
        $this->expectExceptionMessage(sprintf('The Halftone image style scans reliably up to version %d (version %d given). To render it anyway, add ignoreScanLimits: true to the Style: new Style(fill: new Fill(ImagePaint::fromPath($path, ImageStyle::Halftone)), ignoreScanLimits: true).', Composer::HALFTONE_CAP, Composer::HALFTONE_CAP + 1));

        (new Composer)->compose($this->matrix(Composer::HALFTONE_CAP + 1), new Style(fill: new Fill($paint)));
    }

    public function testItComposesHalftoneAboveTheCapWhenScanLimitsAreIgnored(): void
    {
        $paint = new ImagePaint(Raster::picture('logo'), ImageStyle::Halftone);

        $this->assertCount(10, (new Composer)->compose($this->matrix(Composer::HALFTONE_CAP + 1), new Style(fill: new Fill($paint), ignoreScanLimits: true))->layers);
    }

    #[DataProvider('halftoneShapeVersions')]
    public function testItRejectsHalftoneForShapesOtherThanSquare(int $version): void
    {
        $this->expectException(UnsupportedShape::class);
        $this->expectExceptionMessage('The Halftone image style needs SquareModule (DotModule given).');

        (new Composer)->compose($this->matrix($version), new Style(module: new DotModule, fill: new Fill(new ImagePaint(Raster::picture('logo'), ImageStyle::Halftone))));
    }

    /**
     * @return array<string, array{int}>
     */
    public static function halftoneShapeVersions(): array
    {
        return ['v2' => [2], 'above the DotModule scan limit' => [Composer::SCAN_LIMITS[DotModule::class] + 1]];
    }

    #[DataProvider('imageStyles')]
    public function testItPaintsEveryEyeWithTheDarkImagePaint(ImageStyle $imageStyle): void
    {
        $paint = new ImagePaint(Raster::picture('logo'), $imageStyle, tint: true);
        $layers = (new Composer)->compose($this->matrix(2), new Style(fill: new Fill($paint)))->layers;

        $this->assertSame(array_fill(0, 6, $paint), array_map(fn (Layer $layer) => $layer->paint, array_slice($layers, -6)));
    }

    #[DataProvider('capped')]
    public function testItRejectsAShapeAboveItsScanLimit(ModuleShape $shape): void
    {
        $limit = Composer::SCAN_LIMITS[$shape::class];

        $this->expectException(ScanLimitExceeded::class);
        $this->expectExceptionMessage(sprintf('%1$s scans reliably on iPhone cameras up to version %2$d (version %3$d given). To render it anyway, add ignoreScanLimits: true to the Style: new Style(module: new %1$s, ignoreScanLimits: true).', class_basename($shape), $limit, $limit + 1));

        (new Composer)->compose($this->matrix($limit + 1), new Style(module: $shape));
    }

    #[DataProvider('capped')]
    public function testItComposesAShapeAboveItsScanLimitWhenScanLimitsAreIgnored(ModuleShape $shape): void
    {
        $this->assertCount(7, (new Composer)->compose($this->matrix(Composer::SCAN_LIMITS[$shape::class] + 1), new Style(module: $shape, ignoreScanLimits: true))->layers);
    }

    #[DataProvider('capped')]
    public function testItComposesAShapeAtItsScanLimit(ModuleShape $shape): void
    {
        $this->assertCount(7, (new Composer)->compose($this->matrix(Composer::SCAN_LIMITS[$shape::class]), new Style(module: $shape))->layers);
    }

    public function testItCapsEveryBuiltInShape(): void
    {
        $this->assertEqualsCanonicalizing(collect(Raster::shapes())->map(fn (array $shape) => $shape[0]::class)->push(SquareModule::class)->unique()->values()->all(), array_keys(Composer::SCAN_LIMITS));
    }

    public function testItSetsNoScanLimitForACustomShape(): void
    {
        $shape = new class implements ModuleShape
        {
            public function path(ModuleGrid $grid): Path
            {
                return new Path;
            }
        };

        $this->assertCount(7, (new Composer)->compose($this->matrix(40), new Style(module: $shape))->layers);
    }

    public function testItsScanLimitIsCaughtAsAnUnsupportedShape(): void
    {
        $this->expectException(UnsupportedShape::class);

        (new Composer)->compose($this->matrix(40), new Style(module: new DotModule));
    }

    /**
     * @param  array{float, float, float, float}  $bounds
     */
    #[DataProvider('logos')]
    public function testItPlacesTheLogoInItsAspectAtTheCentreBetweenTheModulesAndTheEyes(Logo $logo, array $bounds): void
    {
        $layers = (new Composer)->compose($this->encode(10, ErrorCorrection::High), new Style(logo: $logo))->layers;

        $this->assertCount(8, $layers);
        $this->assertSame($logo, $layers[1]->paint);
        $this->assertEqualsWithDelta($bounds, $layers[1]->path->bounds(), 1e-9);
    }

    #[DataProvider('knockedOut')]
    public function testNoLayerCoversAModuleTheLogoKnocksOut(ModuleShape $shape, Fill $fill): void
    {
        $matrix = $this->encode(10, ErrorCorrection::High);
        $logo = Logo::fromBytes(Raster::picture('logo'));
        $knockout = Knockout::for($matrix, $logo);
        $style = new Style(module: $shape, fill: $fill, logo: $logo, ignoreScanLimits: true);
        $layers = (new Composer)->compose($matrix, $style)->layers;
        $empty = Raster::grid($matrix->size, fn () => false);

        $this->assertSame($empty, $this->knocked($layers, $knockout, $matrix->size, $style->margin));
        $this->assertNotSame($empty, $this->knocked((new Composer)->compose($matrix, new Style(module: $shape, fill: $fill))->layers, $knockout, $matrix->size, $style->margin));
        $this->assertSame([count($layers) - 7], array_keys(array_filter($layers, fn (Layer $layer) => $layer->paint instanceof Logo)));
    }

    #[DataProvider('overLimit')]
    public function testItRejectsALogoBelowHighOrDamagingABlockBeyondTheMargin(int $version, ErrorCorrection $errorCorrection, Logo $logo, string $message): void
    {
        $this->expectException(ScanLimitExceeded::class);
        $this->expectExceptionMessage($message);

        (new Composer)->compose($this->encode($version, $errorCorrection), new Style(logo: $logo));
    }

    public function testItCapsTheVersionOfADotLikeShapeWithALogo(): void
    {
        $logo = Logo::fromBytes(Raster::picture('logo'), scale: 0.1, padding: 0);

        $this->assertCount(8, (new Composer)->compose($this->encode(8, ErrorCorrection::High), new Style(module: new DiamondModule, logo: $logo))->layers);
        $this->assertCount(8, (new Composer)->compose($this->encode(9, ErrorCorrection::High), new Style(module: new DiamondModule, logo: $logo, ignoreScanLimits: true))->layers);
        $this->expectException(ScanLimitExceeded::class);
        $this->expectExceptionMessage('DiamondModule with a logo scans reliably on iPhone cameras up to version 8 (version 9 given). To render it anyway, add ignoreScanLimits: true to the Style: new Style(module: new DiamondModule, logo: Logo::fromPath($path), ignoreScanLimits: true).');

        (new Composer)->compose($this->encode(9, ErrorCorrection::High), new Style(module: new DiamondModule, logo: $logo));
    }

    public function testItExemptsAMandatedLogoFromTheHighRuleAndTheShapeCaps(): void
    {
        $this->assertCount(8, (new Composer)->compose($this->encode(25, ErrorCorrection::Medium), new Style(logo: SwissQrBill::overlay(), mandatedLogo: true))->layers);
        $this->assertCount(8, (new Composer)->compose($this->encode(25, ErrorCorrection::Medium), new Style(module: new DotModule, logo: SwissQrBill::overlay(), mandatedLogo: true))->layers);
    }

    public function testItStillChecksTheDamageOfAMandatedLogo(): void
    {
        $this->expectException(ScanLimitExceeded::class);
        $this->expectExceptionMessage('A logo scans reliably when it damages at most 12 codewords in each error correction block (17 in block 2 of version 5).');

        (new Composer)->compose($this->encode(5, ErrorCorrection::Medium), new Style(logo: Logo::fromSvg(Brand::SwissCross->svg(), 0.3, 0), mandatedLogo: true));
    }

    public function testItCapsAnOverlayThatIsNotMandated(): void
    {
        $this->expectException(ScanLimitExceeded::class);
        $this->expectExceptionMessage('SquareModule scans reliably on iPhone cameras up to version 19 (version 25 given).');

        (new Composer)->compose($this->encode(25, ErrorCorrection::Medium), new Style(logo: SwissQrBill::overlay()));
    }

    public function testItComposesALogoBeyondTheMarginWhenScanLimitsAreIgnored(): void
    {
        $this->assertCount(8, (new Composer)->compose($this->encode(2, ErrorCorrection::Medium), new Style(logo: Logo::fromBytes(Raster::picture('logo')), ignoreScanLimits: true))->layers);
        $this->assertCount(8, (new Composer)->compose($this->encode(3, ErrorCorrection::High), new Style(logo: Logo::fromBytes(Raster::picture('logo'), padding: 2), ignoreScanLimits: true))->layers);
    }

    /**
     * @return array<string, array{Logo, array{float, float, float, float}}>
     */
    public static function logos(): array
    {
        $svg = fn (int $width, int $height) => Logo::fromSvg("<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$width} {$height}\"/>");

        return [
            'square' => [Logo::fromBytes(Raster::picture('logo')), [26.8, 26.8, 38.2, 38.2]],
            '2:1' => [$svg(200, 100), [26.8, 29.65, 38.2, 35.35]],
        ];
    }

    /**
     * @return array<string, array{ModuleShape, Fill}>
     */
    public static function knockedOut(): array
    {
        return [
            'squares' => [new SquareModule, new Fill],
            ...array_map(fn (array $shape) => [$shape[0], new Fill], Raster::shapes()),
            'halftone' => [new SquareModule, new Fill(new ImagePaint(Raster::picture('logo'), ImageStyle::Halftone))],
            'tinted texture' => [new SquareModule, new Fill(new ImagePaint(Raster::picture('logo'), ImageStyle::Texture, tint: true))],
        ];
    }

    /**
     * @return array<string, array{int, ErrorCorrection, Logo, string}>
     */
    public static function overLimit(): array
    {
        return [
            'below High' => [2, ErrorCorrection::Medium, Logo::fromBytes(Raster::picture('logo'), scale: 0.1, padding: 0), 'Logos scan reliably only at ErrorCorrection::High (ErrorCorrection::Medium given). Encode with new EncodeOptions(errorCorrection: ErrorCorrection::High). To render it anyway, add ignoreScanLimits: true to the Style: new Style(logo: Logo::fromPath($path), ignoreScanLimits: true).'],
            'damage at High' => [3, ErrorCorrection::High, Logo::fromBytes(Raster::picture('logo'), padding: 2), 'A logo scans reliably when it damages at most 11 codewords in each error correction block (12 in block 2 of version 3). Use a smaller logo scale or padding. To render it anyway, add ignoreScanLimits: true to the Style: new Style(logo: Logo::fromPath($path), ignoreScanLimits: true).'],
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
     * @return array<string, array{ModuleShape}>
     */
    public static function capped(): array
    {
        return [
            'squares' => [new SquareModule],
            'leaves' => [new LeafModule],
            'varied dots' => [new VariedDotsModule],
            'dots' => [new DotModule],
            'diamonds' => [new DiamondModule],
        ];
    }

    /**
     * @return array<string, array{ImageStyle}>
     */
    public static function textured(): array
    {
        return ['texture' => [ImageStyle::Texture], 'mosaic' => [ImageStyle::Mosaic]];
    }

    /**
     * @return array<string, array{ImageStyle}>
     */
    public static function imageStyles(): array
    {
        return [...self::textured(), 'halftone' => [ImageStyle::Halftone]];
    }

    protected function matrix(int $version): Matrix
    {
        return (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: $version));
    }

    protected function encode(int $version, ErrorCorrection $errorCorrection): Matrix
    {
        return (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions($errorCorrection, version: $version, boostErrorCorrection: false));
    }

    /**
     * @param  array<int, Layer>  $layers
     */
    protected function knocked(array $layers, Knockout $knockout, int $size, int $margin): string
    {
        $paths = collect($layers)->reject(fn (Layer $layer) => $layer->paint instanceof Logo)->map(fn (Layer $layer) => SvgPath::of($layer->path));

        return Raster::grid($size, fn (int $x, int $y) => $knockout->covers($x, $y) && $paths->contains(fn (SvgPath $path) => $path->contains($x + $margin + 0.5, $y + $margin + 0.5)));
    }

    protected function modules(Matrix $matrix, bool $dark): string
    {
        return Raster::grid($matrix->size, fn (int $x, int $y) => $matrix->isDark($x, $y) === $dark && ! in_array($matrix->type($x, $y), [ModuleType::Finder, ModuleType::Separator], true));
    }
}
