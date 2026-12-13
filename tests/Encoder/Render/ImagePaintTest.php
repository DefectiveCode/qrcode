<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render;

use Closure;
use GdImage;
use ErrorException;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Render\Fit;
use DefectiveCode\QrCode\Encoder\Render\Fill;
use DefectiveCode\QrCode\Encoder\Render\Color;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Exceptions\InvalidImage;
use DefectiveCode\QrCode\Encoder\Render\ImagePaint;
use DefectiveCode\QrCode\Encoder\Render\ImageStyle;
use DefectiveCode\QrCode\Exceptions\InsufficientContrast;

class ImagePaintTest extends TestCase
{
    #[DataProvider('foreignFormats')]
    public function testItRejectsVectorAndScriptFormats(string $bytes): void
    {
        $this->expectException(InvalidImage::class);
        $this->expectExceptionMessage('The image must be a raster image that an installed image engine can read.');

        ImagePaint::fromBytes($bytes);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function foreignFormats(): array
    {
        return [
            'SVG' => ['<svg xmlns="http://www.w3.org/2000/svg" width="200000" height="200000"/>'],
            'PDF' => ["%PDF-1.4\n1 0 obj << >> endobj\n"],
            'PostScript' => ["%!PS-Adobe-3.0\n0 0 moveto showpage\n"],
        ];
    }

    #[DataProvider('oversized')]
    public function testItRejectsAnOversizedHeaderBeforeDecoding(string $bytes, string $message): void
    {
        $this->expectException(InvalidImage::class);
        $this->expectExceptionMessage($message);

        ImagePaint::fromBytes($bytes);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function oversized(): array
    {
        $chunk = fn (string $type, string $data) => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
        $deflate = deflate_init(ZLIB_ENCODING_DEFLATE) ?: self::fail('zlib is unavailable.');
        $row = str_repeat("\x00", 1 + 4096 * 8);
        $rows = collect(range(1, 4096))->reduce(fn (string $idat) => $idat.deflate_add($deflate, $row, ZLIB_NO_FLUSH), '').deflate_add($deflate, '', ZLIB_FINISH);

        return [
            '20000 px header' => ["\x89PNG\r\n\x1a\n".$chunk('IHDR', pack('NNCCCCC', 20000, 20000, 8, 6, 0, 0, 0)).$chunk('IDAT', (string) gzcompress(str_repeat("\0", 64))).$chunk('IEND', ''), 'The image must be from 1 to 2048 pixels on each side (20000 x 20000).'],
            '16-bit 4096 px PNG of zero rows' => ["\x89PNG\r\n\x1a\n".$chunk('IHDR', pack('NNCCCCC', 4096, 4096, 16, 6, 0, 0, 0)).$chunk('IDAT', $rows).$chunk('IEND', ''), 'The image must be from 1 to 2048 pixels on each side (4096 x 4096).'],
        ];
    }

    #[DataProvider('unreadablePaths')]
    public function testItReadsOnlyLocalFilesAndEchoesNeitherThePathNorTheBytes(string $path, string $message): void
    {
        set_error_handler(fn (int $level, string $message, string $file, int $line): bool => (error_reporting() & $level) === 0 ? true : throw new ErrorException($message, 0, $level, $file, $line));

        try {
            $this->expectException(InvalidImage::class);
            $this->expectExceptionMessageMatches('/^'.preg_quote($message, '/').'$/');

            ImagePaint::fromPath($path);
        } finally {
            restore_error_handler();
        }
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function unreadablePaths(): array
    {
        return [
            'missing file' => ['/nope.png', 'The image cannot be read.'],
            'directory' => [__DIR__, 'The image cannot be read.'],
            'ftp URL' => ['ftp://127.0.0.1:9/logo.png', 'The image cannot be read.'],
            'http URL' => ['http://127.0.0.1:9/logo.png', 'The image cannot be read.'],
            'phar URL' => ['phar://'.__FILE__.'/logo.png', 'The image cannot be read.'],
            'local file that is not an image' => [__FILE__, 'The image must be a raster image that an installed image engine can read.'],
        ];
    }

    public function testItRejectsAFileAboveTheByteCapBeforeReadingIt(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'qr') ?: self::fail('No temporary file.');
        $file = fopen($path, 'r+') ?: self::fail('The temporary file does not open.');

        fwrite($file, self::bytes(4, 4, fn () => 0xFF0000));
        ftruncate($file, 16 * 1024 * 1024 + 1);
        fclose($file);

        try {
            $this->expectException(InvalidImage::class);
            $this->expectExceptionMessageMatches('/^The image cannot be read\.$/');

            ImagePaint::fromPath($path);
        } finally {
            unlink($path);
        }
    }

    /**
     * @param  Closure(): ImagePaint  $paint
     */
    #[DataProvider('undecodable')]
    public function testItThrowsOnlyInvalidImageUnderAnErrorHandlerThatThrowsOnWarnings(Closure $paint): void
    {
        set_error_handler(fn (int $level, string $message, string $file, int $line): bool => (error_reporting() & $level) === 0 ? true : throw new ErrorException($message, 0, $level, $file, $line));

        try {
            $this->expectException(InvalidImage::class);

            $paint();
        } finally {
            restore_error_handler();
        }
    }

    /**
     * @return array<string, array{Closure(): ImagePaint}>
     */
    public static function undecodable(): array
    {
        return [
            'truncated PNG' => [fn () => ImagePaint::fromBytes(substr(self::bytes(64, 64, fn (int $x, int $y) => ($x * 4 << 16) | ($y * 4 << 8) | ($x ^ $y)), 0, 80))],
        ];
    }

    /**
     * @param  array<int, array{int, int, int}>  $samples
     */
    #[DataProvider('fits')]
    public function testItFitsAWideImageIntoTheSquareTexture(Fit $fit, array $samples): void
    {
        $paint = ImagePaint::fromBytes(self::bytes(200, 100, fn (int $x) => match (true) {
            $x < 50 => 0xFF0000,
            $x < 150 => 0x00FF00,
            default => 0x0000FF,
        }), fit: $fit);
        $png = imagecreatefromstring($paint->png) ?: self::fail('The fitted PNG does not decode.');

        $this->assertSame([ImagePaint::SIZE, ImagePaint::SIZE], [imagesx($png), imagesy($png)]);
        $this->assertSame(array_column($samples, 2), array_map(fn (array $sample) => imagecolorat($png, $sample[0], $sample[1]), $samples));
    }

    /**
     * @return array<string, array{Fit, list<array{int, int, int}>}>
     */
    public static function fits(): array
    {
        return [
            'cover crops the centre' => [Fit::Cover, [[20, 128, 0x00FF00], [236, 128, 0x00FF00], [128, 20, 0x00FF00]]],
            'contain adds transparent bands' => [Fit::Contain, [[20, 128, 0xFF0000], [128, 128, 0x00FF00], [236, 128, 0x0000FF], [128, 20, 0x7F000000], [128, 236, 0x7F000000]]],
            'stretch distorts' => [Fit::Stretch, [[20, 20, 0xFF0000], [128, 20, 0x00FF00], [236, 20, 0x0000FF], [20, 236, 0xFF0000]]],
        ];
    }

    #[DataProvider('tones')]
    public function testItRendersTransparentPixelsAsAPlainCode(bool $light, int $mask, int $expected): void
    {
        $paint = ImagePaint::fromBytes(self::bytes(16, 16, fn () => 0x7F3366CC));
        $paint = $light ? $paint->light() : $paint;

        $this->assertSame($expected, imagecolorat($paint->texture(Color::white(), 25), 128, 128) & $mask);
    }

    /**
     * @return array<string, array{bool, int, int}>
     */
    public static function tones(): array
    {
        return [
            'dark becomes opaque black' => [false, 0x7FFFFFFF, 0x000000],
            'light stays transparent' => [true, 0x7F000000, 0x7F000000],
        ];
    }

    #[DataProvider('backgrounds')]
    public function testItClampsEveryTexelToTheContrastAndLumaGap(Color $background, bool $tint): void
    {
        mt_srand(56);
        $paint = ImagePaint::fromBytes(self::bytes(64, 64, fn () => mt_rand(0, 0xFFFFFF)), fit: Fit::Stretch, tint: $tint);
        $floor = $tint ? min(self::luminance(self::pack($background)), ImagePaint::FLOOR) : self::luminance(self::pack($background));
        $luma = $tint ? min(self::luma(self::pack($background)), 255 * (1.055 * ImagePaint::FLOOR ** (1 / 2.4) - 0.055)) : self::luma(self::pack($background));
        $dark = self::texels($paint->texture($background, 25));
        $light = self::texels($paint->light()->texture($background, 25));

        $this->assertGreaterThanOrEqual(4.5, ($floor + 0.05) / (max(0.0, ...array_map(self::luminance(...), $dark)) + 0.05));
        $this->assertGreaterThanOrEqual(ImagePaint::GAP, $luma - max(0.0, ...array_map(self::luma(...), $dark)));
        $this->assertGreaterThanOrEqual(ImagePaint::FLOOR, min(1.0, ...array_map(self::luminance(...), $light)));
        $this->assertGreaterThanOrEqual(ImagePaint::GAP, min(255.0, ...array_map(self::luma(...), $light)) - max(0.0, ...array_map(self::luma(...), $dark)));
    }

    #[DataProvider('unreachable')]
    public function testItRefusesABackgroundOrContrastThatCannotBeMet(ImagePaint $paint, Color $background, string $message): void
    {
        $this->expectException(InsufficientContrast::class);
        $this->expectExceptionMessage($message);

        $paint->texture($background, 25);
    }

    /**
     * @return array<string, array{ImagePaint, Color, string}>
     */
    public static function unreachable(): array
    {
        $red = self::bytes(4, 4, fn () => 0xFF0000);

        return [
            'pure red passes the ratio but not the luma gap' => [ImagePaint::fromBytes($red), new Color(255, 0, 0), 'An image paint needs a background at least 90 BT.601 luma above black (255, 0, 0).'],
            'a tint beyond the light floor' => [ImagePaint::fromBytes($red, contrast: 17, tint: true), Color::white(), 'A tinted or Halftone image paint reaches a contrast ratio of at most 16:1, because its light pixels may be as dark as the light floor (17 given).'],
        ];
    }

    public function testItKeepsAOnePixelShortSideWhenContainingAnExtremeAspect(): void
    {
        $png = imagecreatefromstring(ImagePaint::fromBytes(self::bytes(1, 2048, fn () => 0xFF0000), fit: Fit::Contain)->png) ?: self::fail('The fitted PNG does not decode.');

        $this->assertSame(0xFF0000, imagecolorat($png, 127, 128));
    }

    public function testItStoresAPaletteTextureAsTruecolourOnUnserialize(): void
    {
        $paint = ImagePaint::fromBytes(self::bytes(4, 4, fn () => 0xFF0000));
        $palette = imagecreatetruecolor(ImagePaint::SIZE, ImagePaint::SIZE);
        imagefill($palette, 0, 0, 0x00FF00);
        imagetruecolortopalette($palette, false, 2);
        ob_start();
        imagepng($palette);
        $restored = unserialize(str_replace(serialize($paint->png), serialize((string) ob_get_clean()), serialize($paint)));

        $this->assertInstanceOf(ImagePaint::class, $restored);
        $this->assertTrue(imageistruecolor(imagecreatefromstring($restored->png) ?: self::fail('The stored PNG does not decode.')));
    }

    /**
     * @return array<string, array{Color, bool}>
     */
    public static function backgrounds(): array
    {
        return [
            'white' => [Color::white(), false],
            'cream' => [new Color(255, 248, 220), false],
            'white, tinted' => [Color::white(), true],
            'cream, tinted' => [new Color(255, 248, 220), true],
        ];
    }

    public function testItLetsFillRejectADarkBackground(): void
    {
        $this->expectException(InsufficientContrast::class);

        new Fill(foreground: new ImagePaint(self::bytes(4, 4, fn () => 0xFF0000)), background: Color::black());
    }

    public function testItThrowsWhenBlackCannotReachTheRatio(): void
    {
        $this->expectException(InsufficientContrast::class);
        $this->expectExceptionMessage('at least 7:1 (0, 0, 0, 255 on 128, 128, 128, 255)');

        (new ImagePaint(self::bytes(4, 4, fn () => 0xFF0000), contrast: 7))->texture(new Color(128, 128, 128), 25);
    }

    #[DataProvider('contrasts')]
    public function testItRejectsAContrastOutsideThreeToTwentyOne(float $contrast): void
    {
        $this->expectException(InvalidImage::class);
        $this->expectExceptionMessage(sprintf('(%g)', $contrast));

        new ImagePaint(self::bytes(4, 4, fn () => 0xFF0000), contrast: $contrast);
    }

    /**
     * @return array<string, array{float}>
     */
    public static function contrasts(): array
    {
        return [
            'below 3' => [2.9],
            'above 21' => [21.1],
        ];
    }

    /**
     * @param  list<array{int, int}>  $inside
     * @param  list<array{int, int}>  $outside
     */
    #[DataProvider('placements')]
    public function testItPlacesAScaledImageOnATransparentTexture(float $x, float $y, array $inside, array $outside): void
    {
        $paint = ImagePaint::fromBytes(self::bytes(16, 16, fn () => 0xFF0000), scale: 0.5, x: $x, y: $y);
        $png = imagecreatefromstring($paint->png) ?: self::fail('The placed PNG does not decode.');
        $texture = $paint->texture(Color::white(), 25);

        $this->assertSame([ImagePaint::SIZE, ImagePaint::SIZE], [imagesx($png), imagesy($png)]);
        $this->assertSame(array_fill(0, count($inside), 0xFF0000), array_map(fn (array $point) => imagecolorat($png, ...$point), $inside));
        $this->assertSame(array_fill(0, count($outside), 0x7F000000), array_map(fn (array $point) => imagecolorat($png, ...$point), $outside));
        $this->assertSame(array_fill(0, count($outside), 0x000000), array_map(fn (array $point) => imagecolorat($texture, ...$point), $outside));
    }

    /**
     * @return array<string, array{float, float, list<array{int, int}>, list<array{int, int}>}>
     */
    public static function placements(): array
    {
        return [
            'centred' => [0.5, 0.5, [[64, 64], [128, 128], [191, 191]], [[63, 128], [192, 128], [128, 63], [128, 192]]],
            'off-centre' => [0.7, 0.3, [[115, 13], [178, 76], [242, 140]], [[114, 76], [243, 76], [178, 12], [178, 141]]],
            'clipped at the edge' => [1.0, 0.0, [[192, 0], [255, 0], [255, 63]], [[191, 0], [255, 64], [0, 255]]],
        ];
    }

    #[DataProvider('placementGuards')]
    public function testItRejectsAScaleOrPositionOutsideTheRange(float $scale, float $x, float $y, string $message): void
    {
        $this->expectException(InvalidImage::class);
        $this->expectExceptionMessage($message);

        new ImagePaint(self::bytes(4, 4, fn () => 0xFF0000), scale: $scale, x: $x, y: $y);
    }

    /**
     * @return array<string, array{float, float, float, string}>
     */
    public static function placementGuards(): array
    {
        return [
            'scale 0' => [0.0, 0.5, 0.5, 'The image scale must be above 0 and at most 1 (0)'],
            'scale 1.1' => [1.1, 0.5, 0.5, 'The image scale must be above 0 and at most 1 (1.1)'],
            'scale NaN' => [NAN, 0.5, 0.5, 'The image scale must be above 0 and at most 1'],
            'x below 0' => [1.0, -0.1, 0.5, 'The image position must be from 0 to 1 on each axis (-0.1, 0.5)'],
            'y above 1' => [1.0, 0.5, 1.1, 'The image position must be from 0 to 1 on each axis (0.5, 1.1)'],
        ];
    }

    public function testItRoundTripsThroughSerialize(): void
    {
        $paint = ImagePaint::fromBytes(Raster::picture('logo'), ImageStyle::Mosaic, Fit::Contain, 7, true, 0.5, 0.3, 0.6)->light();

        $this->assertEquals($paint, unserialize(serialize($paint)));
        $this->assertSame(serialize($paint), serialize(unserialize(serialize($paint))));
    }

    /**
     * @param  Closure(ImagePaint): array{string, string}  $tamper
     */
    #[DataProvider('tampered')]
    public function testItValidatesATamperedSerializedPaint(Closure $tamper, string $message): void
    {
        $paint = ImagePaint::fromBytes(self::bytes(4, 4, fn () => 0xFF0000));
        [$search, $replace] = $tamper($paint);

        $this->expectException(InvalidImage::class);
        $this->expectExceptionMessage($message);

        unserialize(str_replace($search, $replace, serialize($paint)));
    }

    /**
     * @return array<string, array{Closure(ImagePaint): array{string, string}, string}>
     */
    public static function tampered(): array
    {
        return [
            'contrast 0' => [fn () => ['s:8:"contrast";d:4.5;', 's:8:"contrast";d:0;'], 'The image contrast must be from 3 to 21 (0).'],
            'a 16 px texture' => [fn (ImagePaint $paint) => [serialize($paint->png), serialize(self::bytes(16, 16, fn () => 0xFF0000))], 'The image cannot be read.'],
        ];
    }

    public function testItPaintsOneFlatAverageColorPerMosaicModule(): void
    {
        $color = fn (int $x, int $y) => (($x + $y) % 3 === 0 ? 63 << 24 : 0) | (($x * 7 + $y * 3) % 61) << 16 | (($x * $y) % 61) << 8 | ($x + 2 * $y) % 61;
        $texture = ImagePaint::fromBytes(self::bytes(ImagePaint::SIZE, ImagePaint::SIZE, $color), ImageStyle::Mosaic)->texture(Color::white(), 16);

        $mismatches = collect(range(0, 16 * 16 - 1))->reject(function (int $module) use ($texture, $color): bool {
            $expected = collect(range(0, 16 * 16 - 1))
                ->map(fn (int $pixel) => $color($module % 16 * 16 + $pixel % 16, intdiv($module, 16) * 16 + intdiv($pixel, 16)))
                ->reduce(fn (array $sum, int $pixel) => array_map(fn (float $total, int $shift) => $total + ($pixel >> $shift & 0xFF) * (127 - ($pixel >> 24)) / 127 / 256, $sum, [16, 8, 0]), [0.0, 0.0, 0.0]);
            $block = collect(range(0, ImagePaint::BLOCK ** 2 - 1))
                ->map(fn (int $texel) => imagecolorat($texture, $module % 16 * ImagePaint::BLOCK + $texel % ImagePaint::BLOCK, intdiv($module, 16) * ImagePaint::BLOCK + intdiv($texel, ImagePaint::BLOCK)))
                ->unique();
            $actual = $block->firstOrFail();

            return $block->count() === 1 && collect([16, 8, 0])->every(fn (int $shift, int $channel) => abs(($actual >> $shift & 0xFF) - $expected[$channel]) <= 2);
        });

        $this->assertSame([16 * ImagePaint::BLOCK, 16 * ImagePaint::BLOCK], [imagesx($texture), imagesy($texture)]);
        $this->assertSame([], $mismatches->values()->all());
    }

    /**
     * @param  Closure(int, int): int  $color
     */
    protected static function bytes(int $width, int $height, Closure $color): string
    {
        $image = imagecreatetruecolor(max(1, $width), max(1, $height));

        imagealphablending($image, false);
        imagesavealpha($image, true);
        collect(range(0, $width * $height - 1))->each(function (int $index) use ($image, $width, $color): void {
            imagesetpixel($image, $index % $width, intdiv($index, $width), $color($index % $width, intdiv($index, $width)));
        });
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    /**
     * @return array<int, int>
     */
    protected static function texels(GdImage $image): array
    {
        return collect(range(0, imagesx($image) * imagesy($image) - 1))
            ->map(fn (int $index) => (int) imagecolorat($image, $index % imagesx($image), intdiv($index, imagesx($image))))
            ->all();
    }

    protected static function pack(Color $color): int
    {
        return $color->red << 16 | $color->green << 8 | $color->blue;
    }

    protected static function luminance(int $color): float
    {
        $linear = fn (int $channel) => $channel / 255 <= 0.04045 ? $channel / 255 / 12.92 : (($channel / 255 + 0.055) / 1.055) ** 2.4;

        return 0.2126 * $linear($color >> 16 & 0xFF) + 0.7152 * $linear($color >> 8 & 0xFF) + 0.0722 * $linear($color & 0xFF);
    }

    protected static function luma(int $color): float
    {
        return 0.299 * ($color >> 16 & 0xFF) + 0.587 * ($color >> 8 & 0xFF) + 0.114 * ($color & 0xFF);
    }
}
