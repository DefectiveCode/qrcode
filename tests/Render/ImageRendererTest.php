<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render;

use DefectiveCode\QrCode\Render\Fill;
use DefectiveCode\QrCode\Render\Color;
use DefectiveCode\QrCode\Render\Style;
use DefectiveCode\QrCode\EncodeOptions;
use DefectiveCode\QrCode\Render\Canvas;
use DefectiveCode\QrCode\Render\Format;
use DefectiveCode\QrCode\Php\PhpEncoder;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Render\Formats\Png;
use DefectiveCode\QrCode\Render\Formats\Jpeg;
use DefectiveCode\QrCode\Render\ImageRenderer;
use DefectiveCode\QrCode\Render\Backend\Backend;

class ImageRendererTest extends TestCase
{
    public function testItFlattensTheBackgroundForAFormatWithoutAlpha(): void
    {
        $this->assertSame('250 240 230 255', $this->background(new Jpeg));
    }

    public function testItKeepsTheBackgroundAlphaForAFormatWithAlpha(): void
    {
        $this->assertSame('250 240 230 0', $this->background(new Png));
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
