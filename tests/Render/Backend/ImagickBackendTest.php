<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render\Backend;

use GdImage;
use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Render\Path;
use DefectiveCode\QrCode\Render\Color;
use DefectiveCode\QrCode\Render\Layer;
use DefectiveCode\QrCode\Render\Style;
use DefectiveCode\QrCode\EncodeOptions;
use DefectiveCode\QrCode\Render\Canvas;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Php\PhpEncoder;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Render\Composer;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Render\Backend\VipsBackend;
use DefectiveCode\QrCode\Render\Backend\ImagickBackend;

class ImagickBackendTest extends TestCase
{
    #[Group('imagick')]
    public function testItDrawsTheModulesUnderACommaDecimalLocale(): void
    {
        $locale = (string) setlocale(LC_ALL, '0');
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: 2));
        $style = new Style;
        $canvas = (new Composer)->compose($matrix, $style);

        $this->assertNotFalse(setlocale(LC_ALL, 'de_DE.UTF-8'));

        try {
            $image = imagecreatefromstring((new ImagickBackend)->draw($canvas));

            $this->assertSame('de_DE.UTF-8', setlocale(LC_NUMERIC, '0'));
        } finally {
            setlocale(LC_ALL, $locale);
        }

        $this->assertInstanceOf(GdImage::class, $image);
        $this->assertSame(
            $matrix->rows()->map(fn (Collection $row) => $row->map(fn (bool $dark) => $dark ? '#' : '.')->implode(''))->implode("\n"),
            collect(range(0, $matrix->size - 1))
                ->map(fn (int $y) => collect(range(0, $matrix->size - 1))
                    ->map(fn (int $x) => $this->red($image, (int) (($x + $style->margin + 0.5) * $style->size / $canvas->extent), (int) (($y + $style->margin + 0.5) * $style->size / $canvas->extent)) < 128 ? '#' : '.')
                    ->implode(''))
                ->implode("\n"),
        );
    }

    /**
     * @param  int<1, max>  $size
     * @param  int<1, max>  $extent
     */
    #[Group('imagick')]
    #[Group('vips')]
    #[DataProvider('scales')]
    public function testItInksOneModuleLikeLibvips(int $size, int $extent): void
    {
        $canvas = new Canvas($size, $extent, Color::white(), [new Layer((new Path)->rectangle(2, 2, 1, 1), Color::black())]);
        $vips = $this->ink((new VipsBackend)->draw($canvas));

        $this->assertEqualsWithDelta($vips, $this->ink((new ImagickBackend)->draw($canvas)), 0.03 * $vips);
    }

    /**
     * @return array<string, array{int<1, max>, int<1, max>}>
     */
    public static function scales(): array
    {
        return [
            '1 px per module' => [33, 33],
            '2 px per module' => [66, 33],
            '9.09 px per module' => [300, 33],
        ];
    }

    protected function ink(string $png): float
    {
        $image = imagecreatefromstring($png);

        $this->assertInstanceOf(GdImage::class, $image);

        return collect(range(0, imagesy($image) - 1))->sum(fn (int $y) => collect(range(0, imagesx($image) - 1))->sum(fn (int $x) => (255 - $this->red($image, $x, $y)) / 255));
    }

    protected function red(GdImage $image, int $x, int $y): int
    {
        $index = imagecolorat($image, $x, $y);

        $this->assertIsInt($index);

        return imagecolorsforindex($image, $index)['red'];
    }
}
