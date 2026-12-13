<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render;

use GdImage;
use Imagick;
use Jcupitt\Vips\Image;
use DefectiveCode\QrCode\Shared\Matrix;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Render\Style;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Encoder\Render\Format;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Encoder\Php\PhpEncoder;
use DefectiveCode\QrCode\Tests\Fixtures\SvgPath;
use DefectiveCode\QrCode\Encoder\Render\Signature;
use DefectiveCode\QrCode\Encoder\Render\Formats\Eps;
use DefectiveCode\QrCode\Encoder\Render\Formats\Gif;
use DefectiveCode\QrCode\Encoder\Render\Formats\Png;
use DefectiveCode\QrCode\Encoder\Render\Formats\Svg;
use DefectiveCode\QrCode\Encoder\Render\Formats\Avif;
use DefectiveCode\QrCode\Encoder\Render\Formats\Jpeg;
use DefectiveCode\QrCode\Encoder\Render\Formats\Tiff;
use DefectiveCode\QrCode\Encoder\Render\Formats\WebP;
use DefectiveCode\QrCode\Encoder\Render\ImageRenderer;
use DefectiveCode\QrCode\Encoder\Render\Backend\Backend;
use DefectiveCode\QrCode\Encoder\Render\Backend\GdBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\EpsBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\SvgBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\VipsBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\ImagickBackend;

class SignatureTest extends TestCase
{
    protected const string TAG = 'defectivecode/qrcode https://defectivecode.com/packages/qrcode';

    public function testItWritesAMetadataElementStraightAfterTheOpeningSvgTag(): void
    {
        $svg = $this->render(new SvgBackend, new Svg);

        $this->assertSame(self::TAG, Signature::TAG);
        $this->assertMatchesRegularExpression('/^<svg [^>]*><metadata>'.preg_quote(self::TAG, '/').'<\/metadata><rect /', $svg);
        $this->assertNotFalse(simplexml_load_string($svg));
    }

    public function testItWritesACreatorCommentAfterTheEpsHeader(): void
    {
        $this->assertStringStartsWith("%!PS-Adobe-3.0 EPSF-3.0\n%%Creator: ".self::TAG."\n%%BoundingBox: ", $this->render(new EpsBackend, new Eps));
    }

    #[DataProvider('rasters')]
    public function testItStampsGdRastersWhereTheFormatKeepsComments(Format $format): void
    {
        $bytes = $this->render(new GdBackend, $format);

        $this->assertTrue($this->stamped($bytes, $format));
        $this->assertInstanceOf(GdImage::class, imagecreatefromstring($bytes));
    }

    #[Group('imagick')]
    #[DataProvider('rasters')]
    public function testItStampsImagickRastersWhereTheFormatKeepsComments(Format $format): void
    {
        $bytes = $this->render(new ImagickBackend, $format);

        $this->assertTrue($this->stamped($bytes, $format));
        $this->assertTrue((new Imagick)->readImageBlob($bytes));
    }

    #[Group('vips')]
    #[DataProvider('rasters')]
    public function testItStampsVipsRastersWhereTheFormatKeepsComments(Format $format): void
    {
        $bytes = $this->render(new VipsBackend, $format);

        $this->assertTrue($this->stamped($bytes, $format));
        $this->assertNotSame('', Image::newFromBuffer($bytes)->writeToBuffer('.png'));
    }

    #[Group('vips')]
    #[DataProvider('vipsFields')]
    public function testVipsWritesTheTagIntoTheEngineMetadata(Format $format, string $field): void
    {
        $value = Image::newFromBuffer($this->render(new VipsBackend, $format))->get($field);

        $this->assertIsString($value);
        $this->assertMatchesRegularExpression('/^'.preg_quote(self::TAG, '/').'/', $value);
    }

    #[Group('imagick')]
    public function testImagickWritesTheTagIntoTheTiffDescription(): void
    {
        $image = new Imagick;
        $image->readImageBlob($this->render(new ImagickBackend, new Tiff));

        $this->assertSame(self::TAG, $image->getImageProperty('comment'));
    }

    public function testTheTagLeavesTheSymbolUnchanged(): void
    {
        $matrix = $this->matrix();
        $grid = Raster::grid($matrix->size, $matrix->isDark(...));

        $this->assertSame([$grid, $grid], [
            Raster::centres(new GdBackend, $matrix, new Style),
            SvgPath::rasterize(collect(SvgPath::all($this->render(new SvgBackend, new Svg))), (new Style)->margin, $matrix->size),
        ]);
    }

    /**
     * @return array<string, array{Format}>
     */
    public static function rasters(): array
    {
        return [
            'png' => [new Png],
            'jpeg' => [new Jpeg],
            'gif' => [new Gif],
        ];
    }

    /**
     * @return array<string, array{Format, string}>
     */
    public static function vipsFields(): array
    {
        return [
            'webp' => [new WebP, 'exif-ifd0-Software'],
            'avif' => [new Avif, 'exif-ifd0-Software'],
            'tiff' => [new Tiff, 'image-description'],
        ];
    }

    protected function stamped(string $bytes, Format $format): bool
    {
        $tag = self::TAG;
        $text = "tEXtSoftware\0{$tag}";
        $comment = "\xFF\xFE".pack('n', strlen($tag) + 2).$tag;

        return match (true) {
            $format instanceof Png => str_ends_with($bytes, pack('N', strlen($text) - 4).$text.pack('N', crc32($text))."\0\0\0\0IEND\xAE\x42\x60\x82"),
            $format instanceof Jpeg => preg_match('/^\xFF\xD8\xFF[\xE0-\xEF]/', $bytes) === 1 && str_contains($bytes, $comment) && strpos($bytes, $comment) < strpos($bytes, "\xFF\xDB"),
            $format instanceof Gif => str_starts_with($bytes, 'GIF89a') && str_ends_with($bytes, "\x21\xFE".pack('C', strlen($tag)).$tag."\x00\x3B"),
            default => false,
        };
    }

    protected function render(Backend $backend, Format $format): string
    {
        return (new ImageRenderer($backend, $format))->render($this->matrix(), new Style);
    }

    protected function matrix(): Matrix
    {
        return (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions);
    }
}
