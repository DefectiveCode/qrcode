<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Decoder\Native;

use Closure;
use GdImage;
use Imagick;
use DefectiveCode\QrCode\DataTypes;
use DefectiveCode\QrCode\Generator;
use DefectiveCode\QrCode\DataTypes\EPC;
use DefectiveCode\QrCode\DataTypes\Pix;
use DefectiveCode\QrCode\DataTypes\Url;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\DataTypes\WiFi;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\DataTypes\VCard;
use DefectiveCode\QrCode\DataTypes\Crypto;
use DefectiveCode\QrCode\Decoder\Decoders;
use DefectiveCode\QrCode\DataTypes\Currency;
use DefectiveCode\QrCode\Decoder\ContentType;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Decoder\DecoderDriver;
use DefectiveCode\QrCode\Tests\Fixtures\Corpus;
use DefectiveCode\QrCode\Exceptions\CodeNotFound;
use DefectiveCode\QrCode\Exceptions\InvalidImage;
use DefectiveCode\QrCode\DataTypes\OneTimePassword;
use DefectiveCode\QrCode\Tests\Fixtures\DataTypes\Greedy;

#[Group('native')]
class NativeDecoderTest extends TestCase
{
    public function testItThrowsWhenTheFrameHoldsNoCode(): void
    {
        $this->expectException(CodeNotFound::class);
        $this->expectExceptionMessage('No QR code was found in the image.');

        Decoders::make()->read(self::blank());
    }

    public function testItReturnsAnEmptyCollectionWhenTheFrameHoldsNoCode(): void
    {
        $this->assertTrue(Decoders::make()->readAll(self::blank())->isEmpty());
    }

    public function testItReadsEveryCodeInAFrame(): void
    {
        $canvas = imagecreatetruecolor(640, 220);
        imagefill($canvas, 0, 0, 0xFFFFFF);
        collect(['one', 'two', 'three'])->each(fn (string $text, int $index) => imagecopy($canvas, imagecreatefromstring(self::render($text, 200)) ?: self::fail('The render does not decode.'), 10 + $index * 210, 10, 0, 0, 200, 200));
        ob_start();
        imagepng($canvas);

        $codes = Decoders::make()->readAll((string) ob_get_clean());

        $this->assertEqualsCanonicalizing(['one', 'two', 'three'], $codes->pluck('text')->all());
        $this->assertCount(3, $codes->map(fn ($code) => $code->corners->topLeft->x)->unique());
    }

    #[DataProvider('vectors')]
    public function testItRefusesVectorFormatsAfterTheNativeReaderReportsThemUnsupported(string $bytes): void
    {
        $this->expectException(InvalidImage::class);
        $this->expectExceptionMessage('The image must be a raster image that an installed image engine can read.');

        Decoders::make()->read($bytes);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function vectors(): array
    {
        return [
            'SVG' => ['<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"/>'],
            'PostScript' => ["%!PS-Adobe-3.0\n0 0 moveto showpage\n"],
            'PDF' => ["%PDF-1.4\n1 0 obj << >> endobj\n"],
        ];
    }

    public function testItRefusesAHeaderAboveTheReadingLimitBeforeDecoding(): void
    {
        $chunk = fn (string $type, string $data) => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));

        $this->expectException(InvalidImage::class);
        $this->expectExceptionMessage('The image must be from 1 to 8192 pixels on each side (8193 x 8193).');

        Decoders::make()->read("\x89PNG\r\n\x1a\n".$chunk('IHDR', pack('NNCCCCC', 8193, 8193, 8, 0, 0, 0, 0)).$chunk('IDAT', (string) gzcompress("\0")).$chunk('IEND', ''));
    }

    public function testItReadsAHeicThroughTheImageLoader(): void
    {
        $this->assertSame('https://defectivecode.com/heic', Decoders::make()->read((string) file_get_contents(dirname(__DIR__, 2).'/Fixtures/Decoder/code.heic'))->text);
    }

    #[DataProvider('natives')]
    public function testItReadsBmpAndTiffInTheNativeReader(string $format): void
    {
        $image = new Imagick;
        $image->readImageBlob(self::render('native '.$format));
        $image->setImageFormat($format);

        $this->assertSame('native '.$format, Decoders::make()->read($image->getImageBlob())->text);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function natives(): array
    {
        return ['BMP' => ['BMP'], 'TIFF' => ['TIFF']];
    }

    public function testItReportsACorruptBodyBehindAValidHeaderAsUnreadable(): void
    {
        $image = new Imagick;
        $image->readImageBlob(self::render('corrupt'));
        $image->setImageFormat('JPEG');
        $jpeg = $image->getImageBlob();

        $this->expectException(InvalidImage::class);
        $this->expectExceptionMessage('The image cannot be read.');

        Decoders::make()->read(substr_replace($jpeg, str_repeat("\xFF", 20), (int) strpos($jpeg, "\xFF\xC4") + 5, 20));
    }

    /**
     * @param  class-string  $type
     */
    #[DataProvider('types')]
    public function testItDetectsTheDataTypeOfTheDecodedText(string $text, string $type, Closure $field, mixed $expected): void
    {
        $detected = Decoders::make()->read(self::render($text))->type;

        $this->assertInstanceOf($type, $detected);
        $this->assertSame($expected, $field($detected));
    }

    /**
     * @return array<string, array{string, class-string, Closure, mixed}>
     */
    public static function types(): array
    {
        return [
            'Wi-Fi' => [(string) new WiFi(['ssid' => 'Home', 'encryption' => 'WPA', 'password' => 'secret']), WiFi::class, fn (WiFi $wifi) => $wifi->ssid, 'Home'],
            'EPC' => [(string) new EPC('Franz Mustermann', 'DE71110220330123456789', 'BHBLDEHHXXX', '12.3'), EPC::class, fn (EPC $epc) => $epc->iban, 'DE71110220330123456789'],
            'vCard' => [(string) new VCard('Ada', 'Lovelace'), VCard::class, fn (VCard $card) => [$card->firstName, $card->lastName], ['Ada', 'Lovelace']],
            'Ethereum' => [(string) new Crypto(Currency::Ethereum, '0x5aAeb6053F3E94C9b9A09f33669435E7Ef1BeAed'), Crypto::class, fn (Crypto $crypto) => $crypto->currency, Currency::Ethereum],
            'one-time password' => [(string) new OneTimePassword('JBSWY3DPEHPK3PXP', 'ada@example.com', 'Example'), OneTimePassword::class, fn (OneTimePassword $otp) => $otp->issuer, 'Example'],
            'Pix' => [(string) Pix::key('fulano@example.com', 'Fulano', 'BRASILIA'), Pix::class, fn (Pix $pix) => $pix->key, 'fulano@example.com'],
            'URL' => ['https://defectivecode.com/qr', Url::class, fn (Url $url) => $url->url, 'https://defectivecode.com/qr'],
        ];
    }

    public function testItPrefersARegisteredTypeOverTheUrlCatchAll(): void
    {
        DataTypes::register('loyalty', Greedy::class);

        $this->assertInstanceOf(Greedy::class, Decoders::make()->read(self::render('https://defectivecode.com/loyalty'))->type);
    }

    #[DataProvider('untyped')]
    public function testItLeavesTheTypeEmptyWhenNoGrammarAccepts(string $text): void
    {
        $this->assertNull(Decoders::make()->read(self::render($text))->type);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function untyped(): array
    {
        return [
            'EPC with a bad IBAN' => [str_replace('DE71110220330123456789', 'DE00110220330123456789', (string) new EPC('Franz Mustermann', 'DE71110220330123456789'))],
            'plain text' => ['just some words'],
        ];
    }

    public function testItLeavesBinaryPayloadsUntypedWhenTheTextStopsAtANulByte(): void
    {
        $code = Decoders::make()->read(self::render("https://defectivecode.com/a\0b"));

        $this->assertSame(["https://defectivecode.com/a\0b", null], [$code->bytes, $code->type]);
    }

    public function testItDetectsTheDataTypeOfWideEciText(): void
    {
        $text = 'https://example.org/qr';
        $image = (string) (new Generator)->encoding('UTF-16BE')->format('png')->size(400)->margin(4)->generate($text);
        $code = Corpus::decoder(DecoderDriver::Native)->read($image);

        $this->assertSame($text, $code->text);
        $this->assertTrue($code->hasEci);
        $this->assertSame(ContentType::Text, $code->contentType);
        $this->assertInstanceOf(Url::class, $code->type);
        $this->assertSame($text, $code->type->url);
    }

    public function testItLeavesWideEciTextWithAnEmbeddedNulUntyped(): void
    {
        $text = "https://example.org/qr\0tail";
        $image = (string) (new Generator)->encoding('UTF-16BE')->format('png')->size(400)->margin(4)->generate($text);
        $code = Corpus::decoder(DecoderDriver::Native)->read($image);

        $this->assertSame(mb_convert_encoding($text, 'UTF-16BE', 'UTF-8'), $code->bytes);
        $this->assertTrue($code->hasEci);
        $this->assertSame(ContentType::Text, $code->contentType);
        $this->assertNull($code->type);
    }

    /**
     * @param  Closure(GdImage): GdImage  $turn
     */
    #[DataProvider('turns')]
    public function testItReportsCornersInSymbolOrderWhenRotatedOrMirrored(Closure $turn, bool $mirrored): void
    {
        $image = imagecreatefromstring(self::render('turned')) ?: self::fail('The render does not decode.');
        $image = $turn($image);
        ob_start();
        imagepng($image);

        $code = Decoders::make()->read((string) ob_get_clean());

        $this->assertSame($mirrored, $code->mirrored);
        $this->assertGreaterThan($code->corners->bottomRight->x, $code->corners->topLeft->x);
        $this->assertLessThan($code->corners->bottomRight->y, $code->corners->topLeft->y);
    }

    /**
     * @return array<string, array{Closure(GdImage): GdImage, bool}>
     */
    public static function turns(): array
    {
        return [
            'rotated a quarter clockwise' => [fn (GdImage $image): GdImage => imagerotate($image, -90, 0xFFFFFF) ?: self::fail('The render does not rotate.'), false],
            'mirrored' => [function (GdImage $image): GdImage {
                imageflip($image, IMG_FLIP_HORIZONTAL);

                return $image;
            }, true],
        ];
    }

    protected static function render(string $text, int $size = 300): string
    {
        return (string) (new Generator)->format('png')->size($size)->margin(2)->generate($text);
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
