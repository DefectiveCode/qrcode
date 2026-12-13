<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render;

use GdImage;
use WeakReference;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Render\Fill;
use DefectiveCode\QrCode\Encoder\Render\Tone;
use DefectiveCode\QrCode\Encoder\Render\Color;
use DefectiveCode\QrCode\Encoder\Render\Style;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Encoder\Render\Canvas;
use DefectiveCode\QrCode\Encoder\Render\Format;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Encoder\Php\PhpEncoder;
use DefectiveCode\QrCode\Encoder\Render\Composer;
use DefectiveCode\QrCode\Encoder\Render\Signature;
use DefectiveCode\QrCode\Encoder\Render\ImagePaint;
use DefectiveCode\QrCode\Encoder\Render\ImageStyle;
use DefectiveCode\QrCode\Encoder\Render\Formats\Gif;
use DefectiveCode\QrCode\Encoder\Render\Formats\Png;
use DefectiveCode\QrCode\Encoder\Render\Formats\Jpeg;
use DefectiveCode\QrCode\Encoder\Render\ImageRenderer;
use DefectiveCode\QrCode\Encoder\Render\Backend\Backend;
use DefectiveCode\QrCode\Encoder\Render\Backend\GdBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\VipsBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\ImagickBackend;

class ImageRendererTest extends TestCase
{
    public function testItFlattensTheBackgroundForAFormatWithoutAlpha(): void
    {
        $this->assertSame(Signature::stamp('250 240 230 255', new Jpeg), $this->background(new Jpeg));
    }

    public function testItKeepsTheBackgroundAlphaForAFormatWithAlpha(): void
    {
        $this->assertSame(Signature::stamp('250 240 230 0', new Png), $this->background(new Png));
    }

    #[Group('imagick')]
    public function testItPreparesEachHalftoneTextureOncePerRender(): void
    {
        $paint = new readonly class(collect()) extends ImagePaint
        {
            /**
             * @param  Collection<int, Tone>  $tones
             */
            public function __construct(public Collection $tones)
            {
                parent::__construct(Raster::picture('photo'), ImageStyle::Halftone);
            }

            public function texture(Color $background, int $modules): GdImage
            {
                $this->tones->push($this->tone);

                return parent::texture($background, $modules);
            }
        };
        $matrix = (new PhpEncoder)->encode('hello', new EncodeOptions(version: 2));
        $style = new Style(fill: new Fill($paint));

        (new ImageRenderer(new GdBackend, new Png))->render($matrix, $style);
        (new ImageRenderer(new ImagickBackend, new Png))->render($matrix, $style);

        $this->assertSame([Tone::Light, Tone::Dark, Tone::Light, Tone::Dark], $paint->tones->all());
    }

    public function testItReleasesExpandedMosaicsBetweenPaintRuns(): void
    {
        $source = (new Canvas(1024, 177, Color::white(), []))->textureSource();
        $photo = Raster::picture('photo');
        $small = WeakReference::create($source(new ImagePaint($photo)));

        $this->assertNotNull($small->get());

        $expanded = WeakReference::create($source(new ImagePaint($photo, ImageStyle::Mosaic)));

        $this->assertNull($small->get());
        $this->assertNull($expanded->get());
    }

    #[Group('imagick')]
    #[Group('vips')]
    public function testItWritesATransparentBackgroundToJpegAsItsOpaqueColour(): void
    {
        $jpeg = (new ImageRenderer(new VipsBackend, new Jpeg))->render(
            (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions),
            new Style(fill: new Fill(background: new Color(255, 255, 255, 0))),
        );

        $this->assertSame([255, 255, 255], Raster::rgb(Raster::decode($jpeg), 0, 0));
    }

    #[Group('imagick')]
    #[Group('vips')]
    public function testItKeepsTranslucentInkVisibleInAGif(): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions);
        $style = new Style(size: 300, fill: new Fill(foreground: new Color(0, 0, 0, 110), background: new Color(255, 255, 255, 0)));
        $extent = (new Composer)->compose($matrix, $style)->extent;
        $image = Raster::decode((new ImageRenderer(new VipsBackend, new Gif))->render($matrix, $style));

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), Raster::grid($matrix->size, fn (int $x, int $y) => Raster::rgb(
            $image,
            (int) (($x + $style->margin + 0.5) * $style->size / $extent),
            (int) (($y + $style->margin + 0.5) * $style->size / $extent),
        )[0] < 200));
    }

    protected function background(Format $format): string
    {
        $backend = new class implements Backend
        {
            public function supports(Format $format): bool
            {
                return true;
            }

            public function draw(Canvas $canvas, Format $format): string
            {
                return sprintf('%d %d %d %d', $canvas->background->red, $canvas->background->green, $canvas->background->blue, $canvas->background->alpha);
            }
        };

        return (new ImageRenderer($backend, $format))->render(
            (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions),
            new Style(fill: new Fill(background: new Color(250, 240, 230, 0))),
        );
    }
}
