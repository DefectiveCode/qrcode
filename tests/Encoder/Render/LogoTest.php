<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render;

use Closure;
use Imagick;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Exceptions\InvalidLogo;
use DefectiveCode\QrCode\Exceptions\InvalidImage;
use DefectiveCode\QrCode\Tests\Fixtures\OfflineLogo;
use DefectiveCode\QrCode\Exceptions\UnsupportedPaint;

class LogoTest extends TestCase
{
    #[DataProvider('vectors')]
    public function testItRefusesVectorBytesPassedAsARaster(string $bytes): void
    {
        $this->expectException(InvalidImage::class);
        $this->expectExceptionMessage('The image must be a raster image that an installed image engine can read.');

        Logo::fromBytes($bytes);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function vectors(): array
    {
        return [
            'PDF' => ["%PDF-1.4\n1 0 obj << >> endobj\n"],
            'SVG' => ['<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"/>'],
        ];
    }

    /**
     * @param  Closure(string): Logo  $logo
     */
    #[DataProvider('targas')]
    public function testItReadsATargaOnlyFromAPathEndingInTga(string $name, Closure $logo, ?string $message): void
    {
        $path = sys_get_temp_dir().'/'.uniqid('qr').$name;
        $image = new Imagick;
        $image->newImage(30, 20, '#E5322D');
        $image->setImageFormat('TGA');
        file_put_contents($path, $image->getImageBlob());

        try {
            if ($message !== null) {
                $this->expectException(InvalidImage::class);
                $this->expectExceptionMessage($message);
            }

            $this->assertEqualsWithDelta(1.5, $logo($path)->aspect(), 0.01);
        } finally {
            unlink($path);
        }
    }

    /**
     * @return array<string, array{string, Closure(string): Logo, ?string}>
     */
    public static function targas(): array
    {
        $refusal = 'The image must be a raster image that an installed image engine can read.';

        return [
            'a .tga path' => ['.tga', fn (string $path) => Logo::fromPath($path), null],
            'the same bytes' => ['.tga', fn (string $path) => Logo::fromBytes((string) file_get_contents($path)), $refusal],
            'a .png path' => ['.png', fn (string $path) => Logo::fromPath($path), $refusal],
        ];
    }

    #[DataProvider('rasters')]
    public function testItStoresARasterAsAPngNoLargerThanTheLogoSizeWithAlphaKept(string $bytes, int $width, int $height, int $alpha): void
    {
        $logo = Logo::fromBytes($bytes);
        $image = imagecreatefromstring($logo->image) ?: self::fail('The stored logo does not decode.');

        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $logo->image);
        $this->assertSame([$width, $height], [imagesx($image), imagesy($image)]);
        $this->assertSame($alpha, imagecolorat($image, 0, 0) >> 24 & 0x7F);
        $this->assertSame(0, imagecolorat($image, $width - 1, $height - 1) >> 24 & 0x7F);
        $this->assertEqualsWithDelta($width / $height, $logo->aspect(), 0.01);
    }

    /**
     * @return array<string, array{string, int, int, int}>
     */
    public static function rasters(): array
    {
        return [
            'a 2048 x 1024 PNG downscaled' => [self::halves(2048, 1024, 'imagepng'), 1024, 512, 127],
            'a 300 x 150 PNG kept at its size' => [self::halves(300, 150, 'imagepng'), 300, 150, 127],
            'a JPEG re-encoded as PNG' => [self::halves(120, 160, 'imagejpeg'), 120, 160, 0],
            'a BMP re-encoded as PNG' => [self::halves(64, 32, 'imagebmp'), 64, 32, 0],
        ];
    }

    #[DataProvider('sizedSvgs')]
    public function testItReadsTheSvgAspectFromTheViewBoxOrTheSize(string $svg, float $aspect): void
    {
        $this->assertSame($aspect, Logo::fromSvg($svg)->aspect());
    }

    /**
     * @return array<string, array{string, float}>
     */
    public static function sizedSvgs(): array
    {
        return [
            'viewBox' => ['<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 100" width="10" height="10"/>', 2.0],
            'width and height' => ['<svg xmlns="http://www.w3.org/2000/svg" width="50px" height="100px"/>', 0.5],
        ];
    }

    public function testItGivesASizedSvgAViewBoxSoItScalesIntoItsBox(): void
    {
        $this->assertStringContainsString('viewBox="0 0 50 100"', Logo::fromSvg('<svg xmlns="http://www.w3.org/2000/svg" width="50px" height="100px"/>')->image);
    }

    #[DataProvider('unsafeSvgs')]
    public function testItRejectsAnUnsafeOrUnsizedSvg(string $svg, string $message): void
    {
        $this->expectException(InvalidLogo::class);
        $this->expectExceptionMessage($message);

        Logo::fromSvg($svg);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function unsafeSvgs(): array
    {
        $unsized = 'The SVG logo needs a viewBox of four finite numbers, or a width and height in pixels, each above 0.';
        $unreadable = 'The SVG logo must be well-formed XML of at most 16 MiB with an svg root element in the http://www.w3.org/2000/svg namespace.';

        return [
            'DOCTYPE' => ['<!DOCTYPE svg><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1 1"/>', 'The SVG logo must not contain a DOCTYPE or ENTITY declaration.'],
            'ENTITY' => ['<!DOCTYPE svg [<!ENTITY x "y">]><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1 1">&x;</svg>', 'The SVG logo must not contain a DOCTYPE or ENTITY declaration.'],
            'UTF-16 ENTITY' => [(string) mb_convert_encoding('<?xml version="1.0" encoding="UTF-16"?><!DOCTYPE svg [<!ENTITY x "y">]><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1 1">&x;</svg>', 'UTF-16BE', 'UTF-8'), 'The SVG logo must not contain a DOCTYPE or ENTITY declaration.'],
            'non-svg root' => ['<html viewBox="0 0 1 1"/>', $unreadable],
            'neither viewBox nor size' => ['<svg xmlns="http://www.w3.org/2000/svg"/>', $unsized],
            'no namespace' => ['<svg viewBox="0 0 1 1"/>', $unreadable],
            'a foreign namespace' => ['<svg xmlns="urn:nope" viewBox="0 0 1 1"/>', $unreadable],
            'a three-number viewBox' => ['<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1" width="1" height="1"/>', $unsized],
            'a non-finite viewBox' => ['<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1e400 1"/>', $unsized],
            'inches' => ['<svg xmlns="http://www.w3.org/2000/svg" width="1in" height="0.5in"/>', $unsized],
            'mixed units' => ['<svg xmlns="http://www.w3.org/2000/svg" width="10" height="50%"/>', $unsized],
        ];
    }

    #[DataProvider('bounds')]
    public function testItRejectsAScaleOrPaddingOutsideTheRange(float $scale, int $padding, string $message): void
    {
        $this->expectException(InvalidLogo::class);
        $this->expectExceptionMessage($message);

        Logo::fromSvg('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1 1"/>', $scale, $padding);
    }

    /**
     * @return array<string, array{float, int, string}>
     */
    public static function bounds(): array
    {
        return [
            'scale 0' => [0.0, 1, 'The logo scale must be above 0 and at most 1, and its padding from 0 to 4 modules (0, 1).'],
            'scale 1.1' => [1.1, 1, 'The logo scale must be above 0 and at most 1, and its padding from 0 to 4 modules (1.1, 1).'],
            'scale NaN' => [NAN, 1, 'The logo scale must be above 0 and at most 1, and its padding from 0 to 4 modules'],
            'padding -1' => [0.2, -1, 'The logo scale must be above 0 and at most 1, and its padding from 0 to 4 modules (0.2, -1).'],
            'padding 5' => [0.2, 5, 'The logo scale must be above 0 and at most 1, and its padding from 0 to 4 modules (0.2, 5).'],
        ];
    }

    public function testItRoundTripsThroughSerialize(): void
    {
        $raster = Logo::fromBytes(self::halves(40, 20, 'imagepng'), 0.3, 2);
        $svg = Logo::fromSvg('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 2 1"/>', 0.25, 0);
        $fallback = Logo::fromSvg('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 2 1"/>', fallback: self::halves(40, 20, 'imagepng'));

        $this->assertEquals($raster, unserialize(serialize($raster)));
        $this->assertEquals($svg, unserialize(serialize($svg)));
        $this->assertEquals($fallback, unserialize(serialize($fallback)));
        $this->assertSame(serialize($raster), serialize(unserialize(serialize($raster))));
    }

    public function testItNormalisesTheImageAgainOnUnserialize(): void
    {
        $logo = Logo::fromBytes(self::halves(4, 4, 'imagepng'));
        $restored = unserialize(str_replace(serialize($logo->image), serialize(self::halves(2000, 4, 'imagejpeg')), serialize($logo)));

        $this->assertInstanceOf(Logo::class, $restored);
        $this->assertStringStartsWith("\x89PNG", $restored->image);
        $this->assertSame([1024, 2], array_slice(getimagesizefromstring($restored->image) ?: [], 0, 2));
    }

    public function testItGuardsTheFallbackWhenDecodingAndNormalisesItAgainOnUnserialize(): void
    {
        $logo = Logo::fromSvg('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 2 1"/>', fallback: self::halves(4, 4, 'imagepng'));
        $restored = unserialize(str_replace(serialize($logo->fallback), serialize(self::halves(2000, 4, 'imagejpeg')), serialize($logo)));

        $this->assertInstanceOf(Logo::class, $restored);
        $this->assertStringStartsWith("\x89PNG", (string) $restored->fallback);
        $this->assertSame([1024, 2], array_slice(getimagesizefromstring((string) $restored->fallback) ?: [], 0, 2));
        $this->assertThrows(fn () => new OfflineLogo('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 2 1"/>', true, fallback: '<svg/>')->raster(), InvalidImage::class);
        $this->assertThrows(fn () => unserialize(str_replace(serialize($logo->fallback), serialize('not an image'), serialize($logo))), InvalidImage::class);
    }

    public function testItLoadsAnSvgPathAsAVectorLogo(): void
    {
        $path = sys_get_temp_dir().'/'.uniqid('qr').'.SVG';
        file_put_contents($path, '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 3 1"/>');

        try {
            $logo = Logo::fromPath($path, 0.3, 2);

            $this->assertSame([true, 3.0, 0.3, 2], [$logo->svg, $logo->aspect(), $logo->scale, $logo->padding]);
        } finally {
            unlink($path);
        }
    }

    public function testItStoresARasterAndItsFallbackWithoutGd(): void
    {
        $logo = new readonly class(self::halves(2000, 100, 'imagejpeg')) extends Logo
        {
            protected static function gdLoaded(): bool
            {
                return false;
            }
        };

        $this->assertSame([2000, 100, IMAGETYPE_PNG], array_slice(getimagesizefromstring($logo->png()) ?: [], 0, 3));
        $this->assertSame(20.0, $logo->aspect());
    }

    public function testItRejectsAFallbackThatIsNotAnImageWhenItIsBuilt(): void
    {
        $this->expectException(InvalidImage::class);

        Logo::fromSvg('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 2 1"/>', fallback: 'not a png');
    }

    public function testItStoresAnyRasterPassedToTheConstructorAsAPng(): void
    {
        $this->assertStringStartsWith("\x89PNG", (new Logo(self::halves(8, 8, 'imagejpeg')))->image);
    }

    public function testItDropsTheSvgSizeSoItRastersAtTheViewBoxAspect(): void
    {
        $logo = Logo::fromSvg('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 100" width="10" height="10"><rect width="200" height="100" fill="#e5322d"/></svg>');
        $image = $logo->raster();

        $this->assertStringNotContainsString('width="10"', $logo->image);
        $this->assertSame([1024, 512], [imagesx($image), imagesy($image)]);
    }

    public function testItRasterisesAnSvgToTheLogoSizeAtItsAspect(): void
    {
        $image = Logo::fromSvg('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 100"><rect width="200" height="100" fill="#e5322d"/></svg>')->raster();

        $this->assertSame([Logo::SIZE, Logo::SIZE / 2], [imagesx($image), imagesy($image)]);
        $this->assertSame([0xE5, 0x32, 0x2D], array_values(array_slice(imagecolorsforindex($image, (int) imagecolorat($image, 512, 256)), 0, 3)));
    }

    public function testItNamesVipsWhenAnSvgCannotBeRasterised(): void
    {
        $logo = new readonly class('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1 1"/>', true) extends Logo
        {
            protected static function vipsLoads(): bool
            {
                return false;
            }
        };

        $this->expectException(UnsupportedPaint::class);
        $this->expectExceptionMessage('jcupitt/vips');

        $logo->raster();
    }

    public function testItRasterisesTheSvgThroughVipsEvenWithAFallback(): void
    {
        $image = Logo::fromSvg('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1 1"><rect width="1" height="1" fill="#e5322d"/></svg>', fallback: self::halves(40, 20, 'imagepng'))->raster();

        $this->assertSame([Logo::SIZE, Logo::SIZE], [imagesx($image), imagesy($image)]);
        $this->assertSame([0xE5, 0x32, 0x2D], array_values(array_slice(imagecolorsforindex($image, (int) imagecolorat($image, 512, 512)), 0, 3)));
    }

    public function testItDecodesThePngFallbackWhenVipsCannotRasteriseTheSvg(): void
    {
        $image = new OfflineLogo('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1 1"><rect width="1" height="1" fill="#e5322d"/></svg>', true, fallback: self::halves(40, 20, 'imagepng'))->raster();

        $this->assertSame([40, 20], [imagesx($image), imagesy($image)]);
    }

    /**
     * @param  int<1, max>  $width
     * @param  int<1, max>  $height
     * @param  'imagepng'|'imagejpeg'|'imagebmp'  $encode
     */
    protected static function halves(int $width, int $height, string $encode): string
    {
        $image = imagecreatetruecolor($width, $height);

        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, 0x7F000000);
        imagefilledrectangle($image, intdiv($width, 2), 0, $width - 1, $height - 1, 0xE5322D);
        ob_start();
        $encode($image);

        return (string) ob_get_clean();
    }
}
