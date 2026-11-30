<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render;

use Closure;
use ReflectionProperty;
use DefectiveCode\QrCode\Shared\Matrix;
use DefectiveCode\QrCode\Shared\Rescue;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Render\Style;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Encoder\Render\Canvas;
use DefectiveCode\QrCode\Encoder\Render\Format;
use DefectiveCode\QrCode\Encoder\Php\PhpEncoder;
use DefectiveCode\QrCode\Encoder\Render\Renderer;
use DefectiveCode\QrCode\Encoder\Render\Renderers;
use DefectiveCode\QrCode\Exceptions\UnknownFormat;
use DefectiveCode\QrCode\Encoder\Render\Formats\Bmp;
use DefectiveCode\QrCode\Encoder\Render\Formats\Eps;
use DefectiveCode\QrCode\Encoder\Render\Formats\Gif;
use DefectiveCode\QrCode\Encoder\Render\Formats\Png;
use DefectiveCode\QrCode\Encoder\Render\Signature;
use DefectiveCode\QrCode\Encoder\Render\Formats\Svg;
use DefectiveCode\QrCode\Encoder\Render\Formats\Avif;
use DefectiveCode\QrCode\Encoder\Render\Formats\Jpeg;
use DefectiveCode\QrCode\Encoder\Render\Formats\Tiff;
use DefectiveCode\QrCode\Encoder\Render\Formats\WebP;
use DefectiveCode\QrCode\Encoder\Render\ImageRenderer;
use DefectiveCode\QrCode\Exceptions\UnsupportedFormat;
use DefectiveCode\QrCode\Encoder\Render\Backend\Backend;
use DefectiveCode\QrCode\Encoder\Render\Backend\GdBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\EpsBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\SvgBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\VipsBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\ImagickBackend;
use DefectiveCode\QrCode\Encoder\Render\Formats\TiffCompression;

class RenderersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Renderers::flush();
    }

    protected function tearDown(): void
    {
        Renderers::flush();

        parent::tearDown();
    }

    public function testItRendersSvgAndPngByDefault(): void
    {
        $this->assertStringStartsWith('<svg xmlns="http://www.w3.org/2000/svg" width="300" height="300" viewBox="0 0 33 33">', Renderers::for('svg')->render($this->matrix(), new Style));
        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", Renderers::for('png')->render($this->matrix(), new Style));
    }

    /**
     * @param  list<class-string<Backend>>  $engines
     */
    #[DataProvider('loads')]
    public function testItListsTheLoadedEnginesInPreferenceOrder(bool $vips, array $engines): void
    {
        $renderers = new class extends Renderers
        {
            public static bool $vips = true;

            public static function vipsLoads(): bool
            {
                return self::$vips;
            }

            protected static function imagickLoaded(): bool
            {
                return true;
            }

            protected static function gdLoaded(): bool
            {
                return true;
            }
        };

        $renderers::$vips = $vips;

        $this->assertSame($engines, array_map(fn (Backend $backend) => $backend::class, $renderers::engines()));
    }

    public function testItPicksTheFirstEngineThatCanWriteTheFormat(): void
    {
        $renderers = new class extends Renderers
        {
            public static function engines(): array
            {
                return array_map(fn (string $name) => new class($name) implements Backend
                {
                    public function __construct(protected string $name) {}

                    public function supports(Format $format): bool
                    {
                        return $this->name !== 'vips';
                    }

                    public function draw(Canvas $canvas, Format $format): string
                    {
                        return $this->name;
                    }
                }, ['vips', 'imagick', 'gd']);
            }
        };

        $this->assertSame(Signature::stamp('imagick', new Png), $renderers::for('png')->render($this->matrix(), new Style));
    }

    public function testItWritesEpsWithTheVectorBackend(): void
    {
        $this->assertInstanceOf(EpsBackend::class, $this->backend(Renderers::for('eps')));
    }

    public function testItFallsBackToGdForPngWithoutLibvipsOrImagick(): void
    {
        $renderers = new class extends Renderers
        {
            public static function vipsLoads(): bool
            {
                return false;
            }

            protected static function imagickLoaded(): bool
            {
                return false;
            }
        };

        $this->assertInstanceOf(GdBackend::class, $this->backend($renderers::for('png')));
    }

    public function testItThrowsForPngWithoutAnyEngineButStillRendersSvg(): void
    {
        $renderers = new class extends Renderers
        {
            public static function vipsLoads(): bool
            {
                return false;
            }

            protected static function imagickLoaded(): bool
            {
                return false;
            }

            protected static function gdLoaded(): bool
            {
                return false;
            }
        };

        $this->assertStringStartsWith('<svg', $renderers::for('svg')->render($this->matrix(), new Style));

        $this->expectException(UnsupportedFormat::class);
        $this->expectExceptionMessage('No installed engine can write PNG. Install libvips, Imagick or GD with PNG support.');

        $renderers::for('png');
    }

    #[Group('vips')]
    public function testItDefaultsPngToVipsWhenLibvipsLoads(): void
    {
        $this->assertInstanceOf(VipsBackend::class, $this->backend(Renderers::for('png')));
    }

    public function testItSwapsTheEngineForARegisteredFormat(): void
    {
        $renderer = new ImageRenderer(new SvgBackend, new Svg);

        Renderers::register('png', $renderer);

        $this->assertSame($renderer, Renderers::for('png'));
    }

    public function testItThrowsForAnUnknownFormat(): void
    {
        $this->expectException(UnknownFormat::class);
        $this->expectExceptionMessage('No renderer is registered for the heic format.');

        Renderers::for('heic');
    }

    public function testItResolvesEachFormatNameToTheFormatsDefaults(): void
    {
        $renderers = new class extends Renderers
        {
            public static function engines(): array
            {
                return [new class implements Backend
                {
                    public function supports(Format $format): bool
                    {
                        return true;
                    }

                    public function draw(Canvas $canvas, Format $format): string
                    {
                        return '';
                    }
                }];
            }
        };

        $this->assertEquals(
            ['svg' => new Svg, 'png' => new Png, 'jpeg' => new Jpeg, 'jpg' => new Jpeg, 'gif' => new Gif, 'webp' => new WebP, 'avif' => new Avif, 'tiff' => new Tiff, 'tif' => new Tiff, 'bmp' => new Bmp, 'eps' => new Eps],
            collect(['svg', 'png', 'jpeg', 'jpg', 'gif', 'webp', 'avif', 'tiff', 'tif', 'bmp', 'eps'])->mapWithKeys(fn (string $name) => [$name => $this->format($renderers::for($name))])->all(),
        );
    }

    public function testItKeepsTheSettingsOfAFormatObject(): void
    {
        $format = new Jpeg(quality: 50, progressive: true, dpi: 300);

        Renderers::engine('jpeg', new GdBackend);

        $this->assertSame($format, $this->format(Renderers::for($format)));
    }

    public function testItPinsAnEngineForTheFormatNameAndObject(): void
    {
        $backend = new GdBackend;

        Renderers::engine('jpg', $backend);

        $this->assertSame($backend, $this->backend(Renderers::for('jpeg')));
        $this->assertSame($backend, $this->backend(Renderers::for(new Jpeg)));
    }

    public function testItServesARegisteredRendererForAliasesAndFormatObjects(): void
    {
        $renderer = new ImageRenderer(new SvgBackend, new Svg);

        Renderers::register('jpg', $renderer);

        $this->assertSame([$renderer, $renderer], [Renderers::for('jpeg'), Renderers::for(new Jpeg(quality: 40))]);
    }

    public function testItRefusesAPinnedEngineThatCannotWriteTheFormat(): void
    {
        Renderers::engine(new Tiff, new GdBackend);

        $this->expectExceptionObject(UnsupportedFormat::on(new GdBackend, new Tiff));

        Renderers::for('tiff');
    }

    public function testItSelectsAnEnginePerFormatSettingsAndRemembersEach(): void
    {
        $renderers = new class extends Renderers
        {
            /** @var list<string> */
            public static array $asked = [];

            public static function record(string $name): void
            {
                self::$asked[] = $name;
            }

            public static function engines(): array
            {
                return [new class(self::record(...)) implements Backend
                {
                    public function __construct(protected Closure $record) {}

                    public function supports(Format $format): bool
                    {
                        ($this->record)($format instanceof Tiff ? $format->compression->value : $format->name());

                        return ! $format instanceof Tiff || $format->compression !== TiffCompression::Lzw;
                    }

                    public function draw(Canvas $canvas, Format $format): string
                    {
                        return '';
                    }
                }];
            }
        };

        $renderers::for(new Tiff);
        $renderers::for(new Tiff);
        $refused = collect(range(1, 2))->map(fn () => Rescue::from(UnsupportedFormat::class, fn () => $renderers::for(new Tiff(TiffCompression::Lzw)), 'refused'));

        $this->assertSame(['refused', 'refused'], $refused->all());
        $this->assertSame(['deflate', 'lzw'], $renderers::$asked);
    }

    public function testItRegistersAThirdPartyRenderer(): void
    {
        Renderers::register('text', new class implements Renderer
        {
            public function render(Matrix $matrix, Style $style): string
            {
                return "version {$matrix->version} at {$style->size}";
            }
        });

        $this->assertSame('version 2 at 300', Renderers::for('text')->render($this->matrix(), new Style));
    }

    /**
     * @return array<string, array{bool, list<class-string<Backend>>}>
     */
    public static function loads(): array
    {
        return [
            'libvips loads' => [true, [VipsBackend::class, ImagickBackend::class, GdBackend::class]],
            'libvips does not load' => [false, [ImagickBackend::class, GdBackend::class]],
        ];
    }

    protected function backend(Renderer $renderer): mixed
    {
        return (new ReflectionProperty(ImageRenderer::class, 'backend'))->getValue($renderer);
    }

    protected function format(Renderer $renderer): mixed
    {
        return (new ReflectionProperty(ImageRenderer::class, 'format'))->getValue($renderer);
    }

    protected function matrix(): Matrix
    {
        return (new PhpEncoder)->encode('https://defectivecode.com', new EncodeOptions);
    }
}
