<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests;

use ReflectionProperty;
use Illuminate\Support\Str;
use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Shared\Rescue;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Encoder\Render\Format;
use DefectiveCode\QrCode\Encoder\Render\Renderer;
use DefectiveCode\QrCode\Encoder\Render\Renderers;
use DefectiveCode\QrCode\Encoder\Render\Formats\Bmp;
use DefectiveCode\QrCode\Encoder\Render\Formats\Eps;
use DefectiveCode\QrCode\Encoder\Render\Formats\Gif;
use DefectiveCode\QrCode\Encoder\Render\Formats\Png;
use DefectiveCode\QrCode\Encoder\Render\Formats\Svg;
use DefectiveCode\QrCode\Encoder\Render\Formats\Avif;
use DefectiveCode\QrCode\Encoder\Render\Formats\Jpeg;
use DefectiveCode\QrCode\Encoder\Render\Formats\Tiff;
use DefectiveCode\QrCode\Encoder\Render\Formats\WebP;
use DefectiveCode\QrCode\Encoder\Render\ImageRenderer;
use DefectiveCode\QrCode\Exceptions\UnsupportedFormat;
use DefectiveCode\QrCode\Encoder\Render\Backend\Backend;
use DefectiveCode\QrCode\Encoder\Render\Backend\EpsBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\SvgBackend;

class CapabilitiesTest extends TestCase
{
    #[DataProvider('formats')]
    public function testItWritesEachFormatWithTheFirstLoadedEngineThatSupportsIt(Format $format): void
    {
        $engines = $this->engines();

        $this->assertSame($engines->keys()->first(fn (string $name) => $engines[$name]->supports($format)), $this->writer($format));
    }

    /**
     * @return array<string, array{Format}>
     */
    public static function formats(): array
    {
        return [
            'svg' => [new Svg],
            'png' => [new Png],
            'jpeg' => [new Jpeg],
            'gif' => [new Gif],
            'webp' => [new WebP],
            'avif' => [new Avif],
            'tiff' => [new Tiff],
            'bmp' => [new Bmp],
            'eps' => [new Eps],
        ];
    }

    /**
     * @return Collection<string, Backend>
     */
    protected function engines(): Collection
    {
        return collect([new SvgBackend, new EpsBackend, ...Renderers::engines()])->keyBy(fn (Backend $backend) => Str::before(class_basename($backend), 'Backend'));
    }

    protected function writer(Format $format): ?string
    {
        return Rescue::from(UnsupportedFormat::class, fn () => Str::before(class_basename(get_debug_type($this->backend(Renderers::for($format)))), 'Backend'), null);
    }

    protected function backend(Renderer $renderer): mixed
    {
        return (new ReflectionProperty(ImageRenderer::class, 'backend'))->getValue($renderer);
    }
}
