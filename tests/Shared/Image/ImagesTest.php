<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Shared\Image;

use Imagick;
use Throwable;
use ImagickDraw;
use ImagickPixel;
use ErrorException;
use ImagickException;
use RuntimeException;
use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Shared\Rescue;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Shared\Image\Engine;
use DefectiveCode\QrCode\Shared\Image\Images;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Shared\Image\GdEngine;
use DefectiveCode\QrCode\Exceptions\InvalidImage;
use DefectiveCode\QrCode\Shared\Image\VipsEngine;
use DefectiveCode\QrCode\Shared\Image\RasterFormat;
use DefectiveCode\QrCode\Shared\Image\ImagickEngine;

class ImagesTest extends TestCase
{
    protected const string REFUSAL = 'The image must be a raster image that an installed image engine can read.';

    /**
     * @param  class-string<Engine>  $engine
     */
    #[DataProvider('common')]
    public function testItDecodesTheCommonFormatsToAPngAtTheSourceSizeWithAlphaKept(string $engine, string $format, int $alpha): void
    {
        $png = (new $engine)->png((string) self::raster($format), Images::LIMIT);
        $image = imagecreatefromstring($png) ?: self::fail('The PNG does not decode.');

        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $png);
        $this->assertSame([40, 30], [imagesx($image), imagesy($image)]);
        $this->assertSame($alpha, imagecolorat($image, 0, 0) >> 24 & 0x7F);
        $this->assertSame(0, imagecolorat($image, 39, 29) >> 24 & 0x7F);
    }

    /**
     * @return array<string, array{class-string<Engine>, string, int}>
     */
    public static function common(): array
    {
        return self::crossed(['PNG' => 127, 'JPEG' => 0, 'GIF' => 127, 'WEBP' => 127]);
    }

    /**
     * @param  class-string<Engine>  $engine
     * @param  array{int, int}  $size
     */
    #[DataProvider('extended')]
    public function testItDecodesEveryOtherRasterFormatWhereTheEngineSupportsIt(string $engine, string $bytes, array $size): void
    {
        $image = imagecreatefromstring((new $engine)->png($bytes, Images::LIMIT)) ?: self::fail('The PNG does not decode.');

        $this->assertSame($size, [imagesx($image), imagesy($image)]);
    }

    /**
     * @return array<string, array{class-string<Engine>, string, array{int, int}}>
     */
    public static function extended(): array
    {
        $rasters = collect(['AVIF', 'TIFF', 'BMP', 'JXL', 'ICO', 'PNM', 'PSD', 'JP2', 'QOI', 'HDR'])
            ->mapWithKeys(fn (string $format) => [$format => self::raster($format)])
            ->filter(fn (?string $bytes) => $bytes !== null)
            ->map(fn (?string $bytes) => [(string) $bytes, [40, 30]])
            ->put('HEIC', [(string) file_get_contents(dirname(__DIR__, 2).'/Fixtures/Decoder/code.heic'), [300, 300]]);

        return collect(self::crossed($rasters->all()))
            ->filter(fn (array $row) => (new $row[0])->accepts($row[2][0]))
            ->map(fn (array $row) => [$row[0], $row[2][0], $row[2][1]])
            ->all();
    }

    public function testItFallsThroughToTheNextEngineThatReadsTheFormat(): void
    {
        $bmp = (string) self::raster('BMP');

        $this->assertFalse((new VipsEngine)->accepts($bmp));
        $this->assertSame([40, 30], array_slice(getimagesizefromstring(Images::png($bmp, Images::LIMIT)) ?: [], 0, 2));
    }

    #[DataProvider('vectors')]
    public function testItRefusesVectorAndScriptFormatsBeforeAnyEngineSeesThem(string $bytes): void
    {
        $engines = Images::engines()->all();

        $this->assertSame(array_fill(0, count($engines), false), array_map(fn (Engine $engine) => $engine->accepts($bytes), $engines));
        $this->assertSame(array_fill(0, count($engines) + 1, self::REFUSAL), array_map(fn (callable $png) => Rescue::from(InvalidImage::class, $png, fn (Throwable $refusal) => $refusal->getMessage()), [
            ...array_map(fn (Engine $engine) => fn () => $engine->png($bytes, Images::LIMIT), $engines),
            fn () => Images::png($bytes, Images::LIMIT),
        ]));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function vectors(): array
    {
        return [
            'SVG' => ['<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"/>'],
            'PDF' => ["%PDF-1.4\n1 0 obj << >> endobj\n"],
            'PostScript' => ["%!PS-Adobe-3.0\n0 0 moveto showpage\n"],
            'EPS' => ["%!PS-Adobe-3.0 EPSF-3.0\n%%BoundingBox: 0 0 10 10\n"],
            'MVG' => ["push graphic-context\nviewbox 0 0 10 10\npop graphic-context\n"],
            'MSL' => ['<?xml version="1.0"?><image><read filename="/etc/passwd"/></image>'],
            'text:' => ['text:/etc/passwd'],
            'url:' => ['url:http://127.0.0.1:9/x.png'],
        ];
    }

    /**
     * @param  class-string<Engine>  $engine
     */
    #[DataProvider('disguised')]
    public function testItRefusesPngMagicWithAVectorBodyAsABrokenPng(string $engine, string $name, string $body): void
    {
        $this->expectException(InvalidImage::class);
        $this->expectExceptionMessageMatches('/^The image (cannot be read|must be from 1 to 2048 pixels on each side \(\d+ x \d+\))\.$/');

        (new $engine)->png("\x89PNG\r\n\x1a\n".$body, Images::LIMIT);
    }

    /**
     * @return array<string, array{class-string<Engine>, string, string}>
     */
    public static function disguised(): array
    {
        return self::crossed([
            'SVG body' => '<svg xmlns="http://www.w3.org/2000/svg"><image href="https://127.0.0.1:9/x.png"/></svg>',
            'MVG body' => "push graphic-context\nimage over 0,0 1,1 'ephemeral:/etc/passwd'\n",
        ]);
    }

    /**
     * @param  class-string<Engine>  $engine
     */
    #[DataProvider('engines')]
    public function testItReadsTheSizeFromTheHeaderBeforeDecoding(string $engine): void
    {
        $chunk = fn (string $type, string $data) => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
        $header = "\x89PNG\r\n\x1a\n".$chunk('IHDR', pack('NNCCCCC', 9000, 9000, 8, 6, 0, 0, 0)).$chunk('IDAT', (string) gzcompress(str_repeat("\0", 64))).$chunk('IEND', '');

        $this->expectException(InvalidImage::class);
        $this->expectExceptionMessage('The image must be from 1 to 2048 pixels on each side (9000 x 9000).');

        (new $engine)->png($header, Images::LIMIT);
    }

    /**
     * @param  class-string<Engine>  $engine
     */
    #[DataProvider('oversizedSequences')]
    public function testItMeasuresTheFirstFrameOfASequence(string $engine, string $bytes): void
    {
        $this->expectException(InvalidImage::class);
        $this->expectExceptionMessage('The image must be from 1 to 2048 pixels on each side (2100 x 2100).');

        (new $engine)->png($bytes, Images::LIMIT);
    }

    /**
     * @return array<string, array{class-string<Engine>, string}>
     */
    public static function oversizedSequences(): array
    {
        return self::accepted(collect(['GIF', 'TIFF'])->mapWithKeys(fn (string $format) => [$format => self::sequence($format, [2100, 2100, '#E5322D'], [10, 10, '#1B2A6B'])])->all());
    }

    /**
     * @param  class-string<Engine>  $engine
     */
    #[DataProvider('sequences')]
    public function testItDecodesOnlyTheFirstFrameOfASequence(string $engine, string $bytes): void
    {
        $image = imagecreatefromstring((new $engine)->png($bytes, Images::LIMIT)) ?: self::fail('The PNG does not decode.');

        $this->assertSame([40, 30], [imagesx($image), imagesy($image)]);
        $this->assertSame([0xE5, 0x32, 0x2D], array_values(array_slice(imagecolorsforindex($image, (int) imagecolorat($image, 39, 29)), 0, 3)));
    }

    /**
     * @return array<string, array{class-string<Engine>, string}>
     */
    public static function sequences(): array
    {
        return self::accepted(collect(['GIF', 'TIFF'])->mapWithKeys(fn (string $format) => [$format => self::sequence($format, [40, 30, '#E5322D'], [40, 30, '#1B2A6B'])])->all());
    }

    #[DataProvider('beyondGd')]
    public function testGdRefusesMoreThanTheLimitEvenWhenTheCallerAllowsMore(string $bytes, string $size): void
    {
        $this->expectException(InvalidImage::class);
        $this->expectExceptionMessage("The image must be from 1 to 2048 pixels on each side ({$size}).");

        (new GdEngine)->png($bytes, 8192);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function beyondGd(): array
    {
        $chunk = fn (string $type, string $data) => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));

        return collect([
            'PNG' => ["\x89PNG\r\n\x1a\n".$chunk('IHDR', pack('NNCCCCC', 4096, 2049, 8, 6, 0, 0, 0)).$chunk('IDAT', (string) gzcompress("\0")).$chunk('IEND', ''), '4096 x 2049'],
            'a 1 KB AVIF' => [(string) file_get_contents(dirname(__DIR__, 2).'/Fixtures/Decoder/oversized.avif'), '8000 x 8000'],
        ])->filter(fn (array $row) => (new GdEngine)->accepts($row[0]))->all();
    }

    public function testImagickAcceptsTheFormatsEveryBuildReads(): void
    {
        $formats = ['PNG', 'JPEG', 'GIF', 'WEBP', 'TIFF', 'BMP'];

        $this->assertSame(array_fill_keys($formats, true), collect($formats)->mapWithKeys(fn (string $format) => [$format => (new ImagickEngine)->accepts((string) self::raster($format))])->all());
    }

    /**
     * @param  class-string<Engine>  $engine
     */
    #[DataProvider('engines')]
    public function testItRefusesAJpegWithMoreThanAHundredScans(string $engine): void
    {
        $jpeg = (string) self::raster('JPEG');
        $markers = fn (int $total) => str_repeat("\xFF\xDA", $total - substr_count($jpeg, "\xFF\xDA"));
        $scans = fn (int $total) => substr($jpeg, 0, 2)."\xFF\xFE".pack('n', strlen($markers($total)) + 2).$markers($total).substr($jpeg, 2);

        $this->assertStringStartsWith("\x89PNG", (new $engine)->png($scans(100), Images::LIMIT));
        $this->assertThrows(fn () => (new $engine)->png($scans(101), Images::LIMIT), InvalidImage::class, 'The image cannot be read.');
        $this->assertThrows(fn () => (new $engine)->luma($scans(101), Images::LIMIT, 40), InvalidImage::class, 'The image cannot be read.');
    }

    public function testItFallsThroughWhenAnEngineCannotDecodeAFormatItAccepts(): void
    {
        $images = new class extends Images
        {
            public static function engines(?RasterFormat $format = null): Collection
            {
                return collect([new class extends GdEngine
                {
                    protected function decode(string $bytes): string
                    {
                        throw $this->failure(new RuntimeException("no decode delegate for this image format `HEIC'"));
                    }
                }, new GdEngine]);
            }
        };

        $this->assertStringStartsWith("\x89PNG", $images::png((string) self::raster('PNG'), Images::LIMIT));
    }

    public function testItStopsAtTheFirstEngineForABrokenImage(): void
    {
        $images = new class extends Images
        {
            public static function engines(?RasterFormat $format = null): Collection
            {
                return collect([new class extends GdEngine
                {
                    protected function decode(string $bytes): string
                    {
                        throw $this->failure(new RuntimeException('premature end of file'));
                    }
                }, new GdEngine]);
            }
        };

        $this->expectException(InvalidImage::class);
        $this->expectExceptionMessage('The image cannot be read.');

        $images::png((string) self::raster('PNG'), Images::LIMIT);
    }

    #[DataProvider('unreadablePaths')]
    public function testItReadsOnlyLocalFilesOfAtMostSixteenMebibytes(string $path): void
    {
        $this->expectException(InvalidImage::class);
        $this->expectExceptionMessage('The image cannot be read.');

        Images::read($path);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unreadablePaths(): array
    {
        return [
            'UNC' => ['\\\\server\\share\\logo.png'],
            'network' => ['//server/share/logo.png'],
            'stream wrapper' => ['file:///etc/passwd'],
        ];
    }

    public function testItRefusesMoreThanSixteenMebibytes(): void
    {
        $this->expectException(InvalidImage::class);
        $this->expectExceptionMessage('The image cannot be read.');

        Images::png((string) self::raster('PNG').str_repeat("\0", Engine::BYTES), Images::LIMIT);
    }

    /**
     * @param  class-string<Engine>  $engine
     */
    #[DataProvider('engines')]
    public function testItThrowsOnlyInvalidImageForACorruptBodyUnderAnErrorHandlerThatThrowsOnWarnings(string $engine): void
    {
        $corrupt = substr((string) self::raster('JPEG'), 0, 200).str_repeat("\xA5", 64);
        $instance = new $engine;

        set_error_handler(fn (int $level, string $message, string $file, int $line): bool => (error_reporting() & $level) === 0 ? true : throw new ErrorException($message, 0, $level, $file, $line));

        try {
            $this->expectException(InvalidImage::class);

            $instance->png($corrupt, Images::LIMIT);
        } finally {
            restore_error_handler();
        }
    }

    /**
     * @return array<string, array{class-string<Engine>}>
     */
    public static function engines(): array
    {
        return collect(['vips' => new VipsEngine, 'imagick' => new ImagickEngine, 'gd' => new GdEngine])->filter(fn (Engine $engine) => $engine->available())->map(fn (Engine $engine) => [$engine::class])->all();
    }

    /**
     * @template TValue
     *
     * @param  array<string, TValue>  $values
     * @return array<string, array{class-string<Engine>, string, TValue}>
     */
    protected static function crossed(array $values): array
    {
        return collect(self::engines())
            ->flatMap(fn (array $engine, string $name) => collect($values)->mapWithKeys(fn (mixed $value, string $key) => ["{$key} on {$name}" => [$engine[0], $key, $value]]))
            ->all();
    }

    /**
     * @param  array<string, string>  $bytes
     * @return array<string, array{class-string<Engine>, string}>
     */
    protected static function accepted(array $bytes): array
    {
        return collect(self::crossed($bytes))
            ->filter(fn (array $row) => (new $row[0])->accepts($row[2]))
            ->map(fn (array $row) => [$row[0], $row[2]])
            ->all();
    }

    /**
     * @param  array{int, int, string}  ...$frames
     */
    protected static function sequence(string $format, array ...$frames): string
    {
        $image = new Imagick;
        collect($frames)->each(function (array $frame) use ($image, $format): void {
            $image->newImage($frame[0], $frame[1], new ImagickPixel($frame[2]), $format);
        });
        $image->setCompression(Imagick::COMPRESSION_LZW);

        return $image->getImagesBlob();
    }

    protected static function raster(string $format): ?string
    {
        if (Imagick::queryFormats($format) === []) {
            return null;
        }

        $image = new Imagick;
        $image->newImage(40, 30, new ImagickPixel('transparent'));
        $draw = new ImagickDraw;
        $draw->setFillColor('#E5322D');
        $draw->rectangle(20, 0, 39, 29);
        $image->drawImage($draw);
        $image->setImageFormat($format === 'BMP' ? 'BMP3' : $format);

        return Rescue::from(ImagickException::class, fn () => $image->getImageBlob(), null);
    }
}
