<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render\Backend;

use Closure;
use GdImage;
use DefectiveCode\QrCode\Matrix;
use DefectiveCode\QrCode\Render\Style;
use DefectiveCode\QrCode\EncodeOptions;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Php\PhpEncoder;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Render\Composer;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Render\Backend\Backend;
use DefectiveCode\QrCode\Render\Backend\GdBackend;
use DefectiveCode\QrCode\Render\Backend\VipsBackend;
use DefectiveCode\QrCode\Render\Backend\ImagickBackend;

class RasterParityTest extends TestCase
{
    #[Group('imagick')]
    #[DataProvider('cases')]
    public function testImagickMatchesTheMatrix(int $version, int $size): void
    {
        $matrix = $this->matrix($version);

        $this->assertSame($this->grid($matrix, $matrix->isDark(...)), $this->sample(new ImagickBackend, $matrix, new Style(size: $size)));
    }

    #[Group('vips')]
    #[DataProvider('cases')]
    public function testVipsMatchesTheMatrix(int $version, int $size): void
    {
        $matrix = $this->matrix($version);

        $this->assertSame($this->grid($matrix, $matrix->isDark(...)), $this->sample(new VipsBackend, $matrix, new Style(size: $size)));
    }

    #[Group('imagick')]
    #[Group('vips')]
    #[DataProvider('cases')]
    public function testTheEnginesAgreeAtEveryModuleCentre(int $version, int $size): void
    {
        $matrix = $this->matrix($version);
        $style = new Style(size: $size);
        $gd = $this->sample(new GdBackend, $matrix, $style);

        $this->assertSame($gd, $this->sample(new ImagickBackend, $matrix, $style));
        $this->assertSame($gd, $this->sample(new VipsBackend, $matrix, $style));
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function cases(): array
    {
        return [
            'v1 at 100' => [1, 100],
            'v1 at 301' => [1, 301],
            'v1 at 1000' => [1, 1000],
            'v7 at 301' => [7, 301],
            'v7 at 1000' => [7, 1000],
            'v40 at 1000' => [40, 1000],
        ];
    }

    protected function matrix(int $version): Matrix
    {
        return (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: $version));
    }

    protected function sample(Backend $backend, Matrix $matrix, Style $style): string
    {
        $image = imagecreatefromstring($backend->draw((new Composer)->compose($matrix, $style)));
        $scale = $style->size / ($matrix->size + $style->margin * 2);

        $this->assertInstanceOf(GdImage::class, $image);
        $this->assertSame($style->size, imagesx($image));

        return $this->grid($matrix, fn (int $x, int $y) => $this->isDark($image, (int) (($x + $style->margin + 0.5) * $scale), (int) (($y + $style->margin + 0.5) * $scale)));
    }

    protected function isDark(GdImage $image, int $x, int $y): bool
    {
        $index = imagecolorat($image, $x, $y);

        $this->assertIsInt($index);

        return imagecolorsforindex($image, $index)['red'] < 128;
    }

    /**
     * @param  Closure(int, int): bool  $dark
     */
    protected function grid(Matrix $matrix, Closure $dark): string
    {
        return collect(range(0, $matrix->size - 1))
            ->map(fn (int $y) => collect(range(0, $matrix->size - 1))->map(fn (int $x) => $dark($x, $y) ? '#' : '.')->implode(''))
            ->implode("\n");
    }
}
