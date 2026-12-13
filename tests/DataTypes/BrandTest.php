<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes;

use GdImage;
use DefectiveCode\QrCode\DataTypes\BTC;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\DataTypes\Brand;
use DefectiveCode\QrCode\DataTypes\Crypto;
use DefectiveCode\QrCode\DataTypes\Address;
use DefectiveCode\QrCode\DataTypes\DataType;
use DefectiveCode\QrCode\DataTypes\Lightning;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Shared\Image\Bitmap;
use DefectiveCode\QrCode\Encoder\Render\Style;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\DataTypes\SwissQrBill;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Encoder\Php\PhpEncoder;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Encoder\Render\Composer;
use DefectiveCode\QrCode\Encoder\Render\Knockout;
use DefectiveCode\QrCode\Encoder\Render\Formats\Eps;
use DefectiveCode\QrCode\Encoder\Render\Formats\Png;
use DefectiveCode\QrCode\Tests\Fixtures\OfflineLogo;
use DefectiveCode\QrCode\Encoder\Render\ImageRenderer;
use DefectiveCode\QrCode\Encoder\Render\Backend\GdBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\EpsBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\ImagickBackend;

class BrandTest extends TestCase
{
    #[DataProvider('brands')]
    public function testItShipsEachMarkAsAnSvgWithA1024PxAlphaPngAndALicenceRow(Brand $brand): void
    {
        $logo = $brand->logo();
        $png = Bitmap::decode($brand->png());
        $info = getimagesizefromstring($brand->png()) ?: [];

        $this->assertTrue($logo->svg);
        $this->assertSame($brand->png(), $logo->fallback);
        $this->assertSame(Logo::SIZE, max(imagesx($png), imagesy($png)));
        $this->assertSame(IMAGETYPE_PNG, $info[2] ?? null);
        $this->assertSame(6, ord($brand->png()[25]));
        $this->assertStringContainsString("| `{$brand->value}.svg` |", (string) file_get_contents(dirname(__DIR__, 2).'/resources/logos/LICENSES.md'));
    }

    #[DataProvider('types')]
    public function testItRendersABundledMarkFromItsPngWithoutVips(DataType $type, Brand $brand, float $scale, int $padding): void
    {
        $logo = new OfflineLogo($brand->svg(), true, $scale, $padding, $brand->png());
        $matrix = (new PhpEncoder)->encode((string) $type, new EncodeOptions(errorCorrection: $type::errorCorrection() ?? ErrorCorrection::High));
        $style = new Style(600, logo: $logo, ignoreScanLimits: $type::errorCorrection() !== null);
        $knockout = Knockout::for($matrix, $logo);
        $outside = fn (string $grid) => Raster::grid($matrix->size, fn (int $x, int $y) => ! $knockout->covers($x, $y) && explode("\n", $grid)[$y][$x] === '#');
        $unit = $style->size / (new Composer)->compose($matrix, $style)->extent;
        [$width, $height] = array_map(fn (float $modules) => $modules * $unit, Knockout::extent($matrix, $logo));
        $mark = self::mean(self::flattened(Bitmap::decode($brand->png())), 0, 0, Logo::SIZE, Logo::SIZE);
        $eps = (new ImageRenderer(new EpsBackend, new Eps))->render($matrix, $style);

        collect([new GdBackend, new ImagickBackend])->each(function ($backend) use ($matrix, $style, $outside, $width, $height, $mark): void {
            $image = Raster::decode((new ImageRenderer($backend, new Png))->render($matrix, $style));

            $this->assertSame($outside(Raster::grid($matrix->size, $matrix->isDark(...))), $outside(Raster::centres($backend, $matrix, $style)));
            $this->assertEqualsWithDelta($mark, self::mean($image, ($style->size - $width) / 2, ($style->size - $height) / 2, $width, $height), 24);
        });

        $this->assertStringContainsString('colorimage', $eps);
        $this->assertLessThanOrEqual(255, max(array_map(strlen(...), explode("\n", $eps))));
    }

    /**
     * @return array<string, array{Brand}>
     */
    public static function brands(): array
    {
        return collect(Brand::cases())->mapWithKeys(fn (Brand $brand) => [$brand->value => [$brand]])->all();
    }

    /**
     * @return array<string, array{DataType, Brand, float, int}>
     */
    public static function types(): array
    {
        return [
            'btc' => [new BTC('1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa', 0.5), Brand::Bitcoin, 0.2, 1],
            'crypto ethereum' => [Crypto::ethereum(CryptoTest::EIP55)->amount('1.5'), Brand::Ethereum, 0.2, 1],
            'lightning' => [Lightning::invoice(LightningTest::COFFEE), Brand::Lightning, 0.2, 1],
            'swiss qr-bill' => [SwissQrBill::creditor('CH5204835012345671000', new Address('Muster Stiftung', 'P.O. Box', null, '3001', 'Bern', 'CH')), Brand::SwissCross, 7 / 46, 0],
        ];
    }

    protected static function flattened(GdImage $image): GdImage
    {
        $canvas = imagecreatetruecolor(imagesx($image), imagesy($image));

        imagefilledrectangle($canvas, 0, 0, imagesx($image) - 1, imagesy($image) - 1, 0xFFFFFF);
        imagecopy($canvas, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));

        return $canvas;
    }

    /**
     * @return list<float>
     */
    protected static function mean(GdImage $image, float $left, float $top, float $width, float $height): array
    {
        $points = collect(range(1, 9))->crossJoin(range(1, 9))->map(fn (array $point) => Raster::rgb($image, (int) ($left + $width * $point[0] / 10), (int) ($top + $height * $point[1] / 10)));

        return array_map(fn (int $channel) => (float) $points->avg(fn (array $rgb) => $rgb[$channel]), [0, 1, 2]);
    }
}
