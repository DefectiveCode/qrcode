<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render;

use ReflectionProperty;
use DefectiveCode\QrCode\Matrix;
use DefectiveCode\QrCode\Render\Style;
use DefectiveCode\QrCode\EncodeOptions;
use DefectiveCode\QrCode\Php\PhpEncoder;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Render\Renderer;
use DefectiveCode\QrCode\Render\Renderers;
use DefectiveCode\QrCode\Render\ImageRenderer;
use DefectiveCode\QrCode\Exceptions\UnknownFormat;
use DefectiveCode\QrCode\Render\Backend\SvgBackend;

class RenderersTest extends TestCase
{
    protected function tearDown(): void
    {
        (new ReflectionProperty(Renderers::class, 'renderers'))->setValue(null, []);

        parent::tearDown();
    }

    public function testItRendersSvgAndPngByDefault(): void
    {
        $this->assertStringStartsWith('<svg xmlns="http://www.w3.org/2000/svg" width="300" height="300" viewBox="0 0 33 33">', Renderers::for('svg')->render($this->matrix(), new Style));
        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", Renderers::for('png')->render($this->matrix(), new Style));
    }

    public function testItSwapsTheEngineForARegisteredFormat(): void
    {
        $renderer = new ImageRenderer(new SvgBackend);

        Renderers::register('png', $renderer);

        $this->assertSame($renderer, Renderers::for('png'));
    }

    public function testItThrowsForAnUnknownFormat(): void
    {
        $this->expectException(UnknownFormat::class);
        $this->expectExceptionMessage('No renderer is registered for the bmp format.');

        Renderers::for('bmp');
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

    protected function matrix(): Matrix
    {
        return (new PhpEncoder)->encode('https://defectivecode.com', new EncodeOptions);
    }
}
