<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render;

use ReflectionProperty;
use DefectiveCode\QrCode\Matrix;
use DefectiveCode\QrCode\Render\Style;
use DefectiveCode\QrCode\EncodeOptions;
use DefectiveCode\QrCode\Render\Canvas;
use DefectiveCode\QrCode\Render\Format;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Php\PhpEncoder;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Render\Renderer;
use DefectiveCode\QrCode\Render\Renderers;
use DefectiveCode\QrCode\Render\Formats\Bmp;
use DefectiveCode\QrCode\Render\Formats\Eps;
use DefectiveCode\QrCode\Render\Formats\Gif;
use DefectiveCode\QrCode\Render\Formats\Png;
use DefectiveCode\QrCode\Render\Formats\Svg;
use DefectiveCode\QrCode\Render\Formats\Avif;
use DefectiveCode\QrCode\Render\Formats\Jpeg;
use DefectiveCode\QrCode\Render\Formats\Tiff;
use DefectiveCode\QrCode\Render\Formats\WebP;
use DefectiveCode\QrCode\Render\ImageRenderer;
use DefectiveCode\QrCode\Render\Backend\Backend;
use DefectiveCode\QrCode\Exceptions\UnknownFormat;
use DefectiveCode\QrCode\Render\Backend\GdBackend;
use DefectiveCode\QrCode\Render\Backend\EpsBackend;
use DefectiveCode\QrCode\Render\Backend\SvgBackend;
use DefectiveCode\QrCode\Render\Backend\VipsBackend;
use DefectiveCode\QrCode\Exceptions\UnsupportedFormat;
use DefectiveCode\QrCode\Render\Backend\ImagickBackend;

class RenderersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->reset();
    }

    protected function tearDown(): void
    {
        $this->reset();

        parent::tearDown();
    }

    public function testItRendersSvgAndPngByDefault(): void
    {
        $this->assertStringStartsWith('<svg xmlns="http://www.w3.org/2000/svg" width="300" height="300" viewBox="0 0 33 33">', Renderers::for('svg')->render($this->matrix(), new Style));
        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", Renderers::for('png')->render($this->matrix(), new Style));
    }

    public function testItListsTheLoadedEnginesInPreferenceOrder(): void
    {
        $renderers = new class extends Renderers
        {
            /**
             * @return list<class-string>
             */
            public static function detected(): array
            {
                return array_map(fn (Backend $backend) => $backend::class, self::engines());
            }

            protected static function vipsLoads(): bool
            {
                return true;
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

        $this->assertSame([VipsBackend::class, ImagickBackend::class, GdBackend::class], $renderers::detected());
    }

    public function testItSkipsLibvipsWhenItDoesNotLoad(): void
    {
        $renderers = new class extends Renderers
        {
            /**
             * @return list<class-string>
             */
            public static function detected(): array
            {
                return array_map(fn (Backend $backend) => $backend::class, self::engines());
            }

            protected static function vipsLoads(): bool
            {
                return false;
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

        $this->assertSame([ImagickBackend::class, GdBackend::class], $renderers::detected());
    }

    public function testItPicksTheFirstEngineThatCanWriteTheFormat(): void
    {
        $renderers = new class extends Renderers
        {
            protected static function engines(): array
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

        $this->assertSame('imagick', $renderers::for('png')->render($this->matrix(), new Style));
    }

    public function testItWritesEpsWithTheVectorBackend(): void
    {
        $this->assertInstanceOf(EpsBackend::class, $this->backend(Renderers::for('eps')));
    }

    public function testItFallsBackToGdForPngWithoutLibvipsOrImagick(): void
    {
        $renderers = new class extends Renderers
        {
            protected static function vipsLoads(): bool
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
            protected static function vipsLoads(): bool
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
            protected static function engines(): array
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

    protected function reset(): void
    {
        (new ReflectionProperty(Renderers::class, 'renderers'))->setValue(null, []);
        (new ReflectionProperty(Renderers::class, 'backends'))->setValue(null, []);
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
