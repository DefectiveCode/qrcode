<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render\Formats;

use Closure;
use DefectiveCode\QrCode\Render\Format;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Render\Formats\Bmp;
use DefectiveCode\QrCode\Render\Formats\Eps;
use DefectiveCode\QrCode\Render\Formats\Gif;
use DefectiveCode\QrCode\Render\Formats\Png;
use DefectiveCode\QrCode\Render\Formats\Svg;
use DefectiveCode\QrCode\Render\Formats\Avif;
use DefectiveCode\QrCode\Render\Formats\Jpeg;
use DefectiveCode\QrCode\Render\Formats\Tiff;
use DefectiveCode\QrCode\Render\Formats\WebP;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Exceptions\InvalidFormat;
use DefectiveCode\QrCode\Render\Formats\TiffCompression;

class FormatTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $settings
     */
    #[DataProvider('defaults')]
    public function testItNamesEachFormatAndDefaultsItsSettings(Format $format, string $name, bool $opaque, array $settings): void
    {
        $this->assertSame([$name, $opaque, $settings], [$format->name(), $format->opaque(), get_object_vars($format)]);
    }

    /**
     * @param  Closure(): Format  $format
     */
    #[DataProvider('invalid')]
    public function testItRejectsASettingOutOfRange(Closure $format, string $message): void
    {
        $this->expectException(InvalidFormat::class);
        $this->expectExceptionMessage($message);

        $format();
    }

    /**
     * @return array<string, array{Format, string, bool, array<string, mixed>}>
     */
    public static function defaults(): array
    {
        return [
            'png' => [new Png, 'png', false, ['compression' => 6, 'dpi' => 72]],
            'jpeg' => [new Jpeg, 'jpeg', true, ['quality' => 90, 'progressive' => false, 'dpi' => 72]],
            'webp' => [new WebP, 'webp', false, ['quality' => null]],
            'avif' => [new Avif, 'avif', false, ['quality' => 80, 'effort' => 4]],
            'gif' => [new Gif, 'gif', true, ['dither' => false]],
            'tiff' => [new Tiff, 'tiff', false, ['compression' => TiffCompression::Deflate, 'dpi' => 72]],
            'bmp' => [new Bmp, 'bmp', true, []],
            'svg' => [new Svg, 'svg', false, []],
            'eps' => [new Eps, 'eps', true, []],
        ];
    }

    /**
     * @return array<string, array{Closure(): Format, string}>
     */
    public static function invalid(): array
    {
        return [
            'png compression' => [fn () => new Png(compression: 10), 'The format compression must be from 0 to 9 (10).'],
            'png dpi' => [fn () => new Png(dpi: 0), 'The format dpi must be from 1 to 65535 (0).'],
            'jpeg quality' => [fn () => new Jpeg(quality: 0), 'The format quality must be from 1 to 100 (0).'],
            'jpeg dpi' => [fn () => new Jpeg(dpi: 65536), 'The format dpi must be from 1 to 65535 (65536).'],
            'webp quality' => [fn () => new WebP(quality: 101), 'The format quality must be from 1 to 100 (101).'],
            'avif quality' => [fn () => new Avif(quality: 101), 'The format quality must be from 1 to 100 (101).'],
            'avif effort' => [fn () => new Avif(effort: 10), 'The format effort must be from 0 to 9 (10).'],
            'tiff dpi' => [fn () => new Tiff(dpi: 0), 'The format dpi must be from 1 to 65535 (0).'],
        ];
    }
}
