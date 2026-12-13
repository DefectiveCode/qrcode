<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Decoder\Php;

use Closure;
use Imagick;
use DefectiveCode\QrCode\Generator;
use DefectiveCode\QrCode\Decoder\Point;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Decoder\DecodedCode;
use DefectiveCode\QrCode\Encoder\Render\Fill;
use DefectiveCode\QrCode\Encoder\Render\Color;
use DefectiveCode\QrCode\Encoder\Render\Style;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Shared\Native\Library;
use DefectiveCode\QrCode\Tests\Fixtures\Corpus;
use DefectiveCode\QrCode\Decoder\Php\PhpDecoder;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Exceptions\CodeNotFound;
use DefectiveCode\QrCode\Decoder\Native\NativeDecoder;

class PhpDecoderTest extends TestCase
{
    protected const string TEXT = 'https://defectivecode.com/qr';

    /**
     * @param  Closure(): string  $render
     */
    #[Group('native')]
    #[DataProvider('renders')]
    public function testItReportsWhatTheNativeReaderReports(Closure $render): void
    {
        $image = $render();
        $php = (new PhpDecoder)->read($image);
        $native = (new NativeDecoder(Library::open()))->read($image);

        $this->assertSame([$native->text, $native->version, $native->errorCorrection, $native->mask, $native->rotation], [$php->text, $php->version, $php->errorCorrection, $php->mask, $php->rotation]);
        $this->assertLessThanOrEqual(2, max(0, ...array_map(fn (Point $ours, Point $theirs) => max(abs($ours->x - $theirs->x), abs($ours->y - $theirs->y)), self::points($php), self::points($native))));
    }

    /**
     * @return array<string, array{Closure(): string}>
     */
    public static function renders(): array
    {
        $render = fn (string $text, ErrorCorrection $errorCorrection, int $version, int $size) => fn () => Corpus::render(Corpus::matrix($text, $errorCorrection, $version), new Style($size));

        return [
            'v2-L' => [$render('HELLO', ErrorCorrection::Low, 2, 300)],
            'v5-M' => [$render(self::TEXT, ErrorCorrection::Medium, 5, 400)],
            'v7-Q' => [$render(self::TEXT, ErrorCorrection::Quartile, 7, 500)],
            'v10-H' => [$render(self::TEXT, ErrorCorrection::High, 10, 600)],
            'v5-M rotated 90°' => [fn () => Corpus::rotated(Corpus::render(Corpus::matrix(self::TEXT), new Style(400)), 90)],
            'v5-M JPEG' => [fn () => Corpus::compressed(Corpus::render(Corpus::matrix(self::TEXT), new Style(400)), 60)],
        ];
    }

    public function testItFlagsAnInvertedCode(): void
    {
        $code = (new PhpDecoder)->read(Corpus::render(Corpus::matrix(self::TEXT), new Style(400, fill: new Fill(Color::white(), Color::black(), checkContrast: false))));

        $this->assertSame([self::TEXT, true, false], [$code->text, $code->inverted, $code->mirrored]);
    }

    public function testItFlagsAMirroredCode(): void
    {
        $image = new Imagick;
        $image->readImageBlob(Corpus::render(Corpus::matrix(self::TEXT), new Style(400)));
        $image->flopImage();
        $code = (new PhpDecoder)->read($image->getImageBlob());

        $this->assertSame([self::TEXT, false, true], [$code->text, $code->inverted, $code->mirrored]);
    }

    public function testItReadsEveryCodeInAFrameInReadingOrder(): void
    {
        $canvas = imagecreatetruecolor(640, 220);
        imagefill($canvas, 0, 0, 0xFFFFFF);
        collect(['one', 'two', 'three'])->each(fn (string $text, int $index) => imagecopy($canvas, imagecreatefromstring((string) (new Generator)->format('png')->size(200)->margin(2)->generate($text)) ?: self::fail('The render does not decode.'), 10 + $index * 210, 10, 0, 0, 200, 200));
        ob_start();
        imagepng($canvas);

        $this->assertSame(['one', 'two', 'three'], (new PhpDecoder)->readAll((string) ob_get_clean())->pluck('text')->all());
    }

    public function testItReadsACodeOnlyALaterResolutionCanResolveBesideALargeOne(): void
    {
        $this->assertSame(['large', 'small'], (new PhpDecoder)->readAll(self::framed(2560, 1400, [[40, 40, 'large', 1200], [2100, 700, 'small', 58]]))->pluck('text')->sort()->values()->all());
    }

    public function testItKeepsACodeNestedInsideAnother(): void
    {
        $this->assertSame([self::TEXT, 'inner'], (new PhpDecoder)->readAll(self::framed(740, 740, [[0, 0, self::TEXT, 740], [320, 320, 'inner', 100]]))->pluck('text')->sort()->values()->all());
    }

    public function testItPlacesCornersOnBothAxesOfANarrowPortrait(): void
    {
        $code = (new PhpDecoder)->read(self::framed(257, 8192, [[3, 7900, 'tall', 250]]));
        $expected = [[23, 7920], [233, 7920], [233, 8130], [23, 8130]];

        $this->assertSame('tall', $code->text);
        $this->assertLessThanOrEqual(4, max(0, ...array_map(fn (Point $point, array $corner) => max(abs($point->x - $corner[0]), abs($point->y - $corner[1])), self::points($code), $expected)));
    }

    public function testItThrowsWhenTheFrameHoldsNoCode(): void
    {
        $this->expectException(CodeNotFound::class);
        $this->expectExceptionMessage('No QR code was found in the image.');

        (new PhpDecoder)->read(self::blank());
    }

    public function testItReturnsAnEmptyCollectionWhenTheFrameHoldsNoCode(): void
    {
        $this->assertTrue((new PhpDecoder)->readAll(self::blank())->isEmpty());
    }

    public function testItSkipsALaterResolutionThatDoesNotFitInMemory(): void
    {
        $image = self::framed(2560, 2560, []);
        $limit = (string) ini_get('memory_limit');
        gc_mem_caches();
        ini_set('memory_limit', (string) (memory_get_usage(true) + 32 * 1_048_576));

        try {
            $this->assertTrue((new PhpDecoder)->readAll($image)->isEmpty());
        } finally {
            ini_set('memory_limit', $limit);
        }
    }

    public function testItReturnsAnEmptyCollectionForAFrameTiledWithFinderPatterns(): void
    {
        $tile = imagecreatetruecolor(8, 8);
        imagefill($tile, 0, 0, 0xFFFFFF);
        imagefilledrectangle($tile, 0, 0, 6, 6, 0x000000);
        imagefilledrectangle($tile, 1, 1, 5, 5, 0xFFFFFF);
        imagefilledrectangle($tile, 2, 2, 4, 4, 0x000000);
        $image = imagecreatetruecolor(1280, 1280);
        imagesettile($image, $tile);
        imagefilledrectangle($image, 0, 0, 1279, 1279, IMG_COLOR_TILED);
        ob_start();
        imagepng($image);

        $this->assertTrue((new PhpDecoder)->readAll((string) ob_get_clean())->isEmpty());
    }

    /**
     * @return list<Point>
     */
    protected static function points(DecodedCode $code): array
    {
        return [$code->corners->topLeft, $code->corners->topRight, $code->corners->bottomRight, $code->corners->bottomLeft];
    }

    /**
     * @param  int<1, max>  $width
     * @param  int<1, max>  $height
     * @param  list<array{int, int, string, int}>  $codes
     */
    protected static function framed(int $width, int $height, array $codes): string
    {
        $canvas = imagecreatetruecolor($width, $height);
        imagefill($canvas, 0, 0, 0xFFFFFF);
        collect($codes)->each(fn (array $code) => imagecopy($canvas, imagecreatefromstring((string) (new Generator)->format('png')->size($code[3])->margin(2)->errorCorrection('H')->generate($code[2])) ?: self::fail('The render does not decode.'), $code[0], $code[1], 0, 0, $code[3], $code[3]));
        ob_start();
        imagepng($canvas);

        return (string) ob_get_clean();
    }

    protected static function blank(): string
    {
        $image = imagecreatetruecolor(120, 80);
        imagefill($image, 0, 0, 0xFFFFFF);
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }
}
