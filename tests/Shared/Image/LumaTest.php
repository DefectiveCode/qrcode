<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Shared\Image;

use Imagick;
use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Shared\Image\Luma;
use DefectiveCode\QrCode\Encoder\Render\Fill;
use DefectiveCode\QrCode\Shared\Image\Engine;
use DefectiveCode\QrCode\Shared\Image\Images;
use DefectiveCode\QrCode\Encoder\Render\Color;
use DefectiveCode\QrCode\Encoder\Render\Style;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Shared\Image\GdEngine;
use DefectiveCode\QrCode\Tests\Fixtures\Corpus;
use DefectiveCode\QrCode\Exceptions\InvalidImage;
use DefectiveCode\QrCode\Shared\Image\VipsEngine;
use DefectiveCode\QrCode\Shared\Image\ImagickEngine;

class LumaTest extends TestCase
{
    #[DataProvider('formats')]
    public function testEveryEngineReadsTheSameGreyLevels(string $bytes): void
    {
        $lumas = self::available()->filter(fn (Engine $engine) => $engine->accepts($bytes))->map(fn (Engine $engine) => $engine->luma($bytes, 8192, 4096));
        $first = self::levels($lumas->first()->pixels ?? '');

        $this->assertGreaterThan(1, $lumas->count());
        $this->assertSame([], $lumas->map(fn (Luma $luma) => max(0, ...array_map(fn (int $a, int $b) => abs($a - $b), $first, self::levels($luma->pixels))))->filter(fn (int $difference) => $difference > 2)->all());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function formats(): array
    {
        $png = Corpus::render(Corpus::matrix('https://defectivecode.com/qr'), new Style(240, fill: new Fill(new Color(0x40, 0x40, 0x40), new Color(0xE0, 0xE0, 0xE0))));

        $formats = [
            'truecolor PNG' => [$png],
            'JPEG' => [self::converted($png, 'JPEG')],
            'GIF' => [self::converted($png, 'GIF')],
            'palette PNG' => [self::converted($png, 'PNG8')],
            'HEIC' => [(string) file_get_contents(dirname(__DIR__, 2).'/Fixtures/Decoder/code.heic')],
            'transparent background' => [Corpus::render(Corpus::matrix('https://defectivecode.com/qr'), new Style(240, fill: new Fill(background: new Color(255, 255, 255, 0))))],
        ];

        return array_filter($formats, fn (array $format) => self::available()->filter(fn (Engine $engine) => $engine->accepts($format[0]))->count() > 1);
    }

    #[DataProvider('engines')]
    public function testItShrinksToTheLongSideAndKeepsTheScale(Engine $engine): void
    {
        $luma = $engine->luma(self::converted(Corpus::render(Corpus::matrix('https://defectivecode.com/qr'), new Style(400)), 'PNG'), 8192, 200);

        $this->assertSame([200, 200, 40000, 2.0], [$luma->width, $luma->height, strlen($luma->pixels), $luma->scale]);
    }

    #[DataProvider('engines')]
    public function testItKeepsASeparateScaleForEachAxis(Engine $engine): void
    {
        $image = new Imagick;
        $image->newImage(257, 8192, 'white', 'png');
        $luma = $engine->luma($image->getImageBlob(), 8192, 1280);

        $this->assertSame([40, 1280, 257 / 40, 6.4], [$luma->width, $luma->height, $luma->scale, $luma->scaleY]);
    }

    #[DataProvider('engines')]
    public function testItReadsOnlyTheFirstFrameOfAnAnimation(Engine $engine): void
    {
        $frame = new Imagick;
        $frame->newImage(10, 10, 'white', 'gif');
        $image = new Imagick;
        $image->newImage(3000, 3000, 'black', 'gif');
        $image->addImage($frame);
        $luma = $engine->luma($image->getImagesBlob(), 8192, 1280);

        $this->assertSame([1280, 1280, 3000 / 1280, "\x00"], [$luma->width, $luma->height, $luma->scale, count_chars($luma->pixels, 3)]);
    }

    #[DataProvider('vectors')]
    public function testItRefusesVectorFormats(string $bytes): void
    {
        $this->expectException(InvalidImage::class);
        $this->expectExceptionMessage('The image must be a raster image that an installed image engine can read.');

        Images::luma($bytes, 8192, 1280);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function vectors(): array
    {
        return [
            'SVG' => ['<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"/>'],
            'PDF' => ["%PDF-1.4\n1 0 obj << >> endobj\n"],
        ];
    }

    public function testGdRefusesAnImageThatDoesNotFitInTheMemoryLimit(): void
    {
        $chunk = fn (string $type, string $data) => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));

        $this->expectException(InvalidImage::class);
        $this->expectExceptionMessageMatches('/^Reading this image \(8000 x 8000\) needs about 500 MB and memory_limit leaves \d+ MB; raise memory_limit\.$/');

        (new GdEngine)->luma("\x89PNG\r\n\x1a\n".$chunk('IHDR', pack('NNCCCCC', 8000, 8000, 8, 0, 0, 0, 0)).$chunk('IDAT', (string) gzcompress(str_repeat("\0", 64))).$chunk('IEND', ''), 8192, 1280);
    }

    /**
     * @return array<string, array{Engine}>
     */
    public static function engines(): array
    {
        return self::available()->map(fn (Engine $engine) => [$engine])->all();
    }

    /**
     * @return Collection<string, Engine>
     */
    protected static function available(): Collection
    {
        return collect(['vips' => new VipsEngine, 'imagick' => new ImagickEngine, 'gd' => new GdEngine])->filter(fn (Engine $engine) => $engine->available());
    }

    /**
     * @return list<int>
     */
    protected static function levels(string $pixels): array
    {
        /** @var list<int> */
        return array_values((array) unpack('C*', $pixels));
    }

    protected static function converted(string $png, string $format): string
    {
        $image = new Imagick;
        $image->readImageBlob($png);
        $image->setImageFormat($format);

        return $image->getImageBlob();
    }
}
