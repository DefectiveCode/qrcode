<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests;

use Closure;
use ReflectionProperty;
use Illuminate\Support\Str;
use InvalidArgumentException;
use DefectiveCode\QrCode\Config;
use Illuminate\Support\HtmlString;
use DefectiveCode\QrCode\Generator;
use DefectiveCode\QrCode\Shared\Mode;
use DefectiveCode\QrCode\Shared\Matrix;
use DefectiveCode\QrCode\Decoder\Decoders;
use DefectiveCode\QrCode\Encoder\Encoders;
use DefectiveCode\QrCode\Encoder\Render\Eye;
use DefectiveCode\QrCode\DataTypes\Lightning;
use DefectiveCode\QrCode\Encoder\Render\Fill;
use DefectiveCode\QrCode\Encoder\Render\Stop;
use DefectiveCode\QrCode\Encoder\Render\Color;
use DefectiveCode\QrCode\Encoder\Render\Style;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Decoder\DecoderDriver;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Tests\Fixtures\Corpus;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Encoder\Render\EyeFill;
use DefectiveCode\QrCode\Exceptions\DataTooLong;
use DefectiveCode\QrCode\Exceptions\InvalidData;
use DefectiveCode\QrCode\Exceptions\InvalidLogo;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Encoder\Render\Renderer;
use DefectiveCode\QrCode\Exceptions\InvalidImage;
use DefectiveCode\QrCode\Encoder\Render\CircleEye;
use DefectiveCode\QrCode\Encoder\Render\DotModule;
use DefectiveCode\QrCode\Encoder\Render\ModuleEye;
use DefectiveCode\QrCode\Encoder\Render\Renderers;
use DefectiveCode\QrCode\Encoder\Render\LeafModule;
use DefectiveCode\QrCode\Encoder\Render\ModuleShape;
use DefectiveCode\QrCode\Encoder\Render\RoundedFrame;
use DefectiveCode\QrCode\Encoder\Render\SquareModule;
use DefectiveCode\QrCode\Encoder\Render\RoundedModule;
use DefectiveCode\QrCode\Exceptions\ScanLimitExceeded;
use DefectiveCode\QrCode\Encoder\Render\LinearGradient;
use DefectiveCode\QrCode\Encoder\Render\RadialGradient;
use DefectiveCode\QrCode\Tests\DataTypes\LightningTest;

class GeneratorTest extends TestCase
{
    protected function tearDown(): void
    {
        (new ReflectionProperty(Renderers::class, 'renderers'))->setValue(null, []);

        parent::tearDown();
    }

    /**
     * @param  Closure(Generator): Generator  $chain
     */
    #[DataProvider('mappings')]
    public function testEachSetterRendersLikeTheObjectApi(Closure $chain, Style $style): void
    {
        $this->assertSame($this->render($this->encode('x'), $style), (string) $chain(new Generator)->generate('x'));
    }

    /**
     * @param  Closure(Generator): mixed  $call
     * @param  class-string<InvalidArgumentException>  $exception
     */
    #[DataProvider('invalid')]
    public function testItRejectsInvalidArgumentsWhenTheyAreGiven(Closure $call, string $exception, string $message): void
    {
        $this->expectException($exception);
        $this->expectExceptionMessage($message);

        $call(new Generator);
    }

    public function testItDefersTheContrastCheckToGenerate(): void
    {
        $generator = (new Generator)->color(255, 255, 255)->backgroundColor(255, 255, 255);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/contrast/');

        $generator->generate('x');
    }

    public function testItRendersEveryFormat(): void
    {
        $this->assertSame($this->render($this->encode('x'), $this->style(), 'png'), (string) (new Generator)->format('png')->generate('x'));
    }

    public function testItAcceptsARegisteredFormat(): void
    {
        Renderers::register('text', new class implements Renderer
        {
            public function render(Matrix $matrix, Style $style): string
            {
                return "version {$matrix->version} at {$style->size}".($style->logo === null ? '' : ' with logo');
            }
        });

        $generator = (new Generator)->format('text');

        $this->assertSame('version 1 at 100', (string) $generator->generate('x'));
        $this->assertSame('version 1 at 100 with logo', (string) $generator->errorCorrection('H')->version(1)->mergeString(Raster::picture('logo'))->generate('hi'));
    }

    public function testItPropagatesRendererErrorsForOptionalLogos(): void
    {
        Renderers::register('text', new class implements Renderer
        {
            public function render(Matrix $matrix, Style $style): string
            {
                return $style->logo === null ? 'plain' : throw new InvalidLogo('Text cannot display a logo.');
            }
        });

        $this->expectException(InvalidLogo::class);
        $this->expectExceptionMessage('Text cannot display a logo.');

        (new Generator)->format('text')->BTC('btcaddress');
    }

    public function testItAppliesTheChosenErrorCorrectionAndVersion(): void
    {
        $this->assertSame($this->render($this->encode('x', new EncodeOptions(ErrorCorrection::High, version: 5)), $this->style()), (string) (new Generator)->errorCorrection('h')->version(5)->generate('x'));
    }

    public function testItReturnsAnHtmlStringOrWritesTheFile(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'qr');
        $expected = $this->render($this->encode('x'), $this->style());

        $this->assertInstanceOf(HtmlString::class, (new Generator)->generate('x'));
        $this->assertNull((new Generator)->generate('x', $file));
        $this->assertSame($expected, file_get_contents($file));

        unlink($file);
    }

    public function testItReturnsAStringWithoutLaravel(): void
    {
        exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/Fixtures/standalone.php'), $output, $status);

        $this->assertSame(0, $status);
        $this->assertSame(['type' => 'string', 'laravel' => []], json_decode(implode($output), true));
    }

    /**
     * @param  Closure(Generator): Generator  $chain
     */
    #[DataProvider('encodings')]
    public function testItTranscodesToTheEncoding(Closure $chain, string $text, string $data, EncodeOptions $options): void
    {
        $this->assertSame($this->render($this->encode($data, $options), $this->style()), (string) $chain(new Generator)->generate($text));
    }

    /**
     * @param  Closure(Generator): Generator  $chain
     */
    #[DataProvider('roundTrips')]
    public function testTheCodeDecodesToTheBytesItWasGiven(Closure $chain, string $text, string $bytes): void
    {
        $code = Decoders::make()->read((string) $chain((new Generator)->format('png')->size(300)->margin(4))->generate($text));

        $this->assertSame(bin2hex($bytes), bin2hex($code->bytes));
    }

    /**
     * @return array<string, array{Closure(Generator): Generator, string, string}>
     */
    public static function roundTrips(): array
    {
        $default = fn (Generator $generator) => $generator;

        return [
            'Latin-1 bytes that look like UTF-8' => [$default, 'æ¼¢', "\xE6\xBC\xA2"],
            'Latin-1 bytes that look like UTF-8 with Kanji on' => [fn (Generator $generator) => $generator->kanji(), 'æ¼¢', "\xE6\xBC\xA2"],
            'Shift JIS half-width kana' => [fn (Generator $generator) => $generator->encoding('shift-jis')->kanji(), 'ﾂｱﾂｱﾂｱﾂｱ', "\xC2\xB1\xC2\xB1\xC2\xB1\xC2\xB1"],
        ];
    }

    public function testItSearchesForKanjiOnlyWhenAsked(): void
    {
        Config::use(Config::current()->with(kanji: true));
        $kanji = $this->render($this->encode('漢字テスト', new EncodeOptions(ErrorCorrection::Low, kanji: true)), $this->style());

        $this->assertSame($kanji, (string) (new Generator)->generate('漢字テスト'));
        $this->assertSame($kanji, (string) (new Generator)->encoding('utf-8')->generate('漢字テスト'));
        $this->assertSame(
            $this->render($this->encode('漢字テスト', new EncodeOptions(ErrorCorrection::Low, eci: 26)), $this->style()),
            (string) (new Generator)->encoding('utf-8')->kanji(false)->generate('漢字テスト'),
        );
    }

    public function testItPointsToKanjiModeWhenAScanLimitStopsJapaneseText(): void
    {
        $this->expectException(ScanLimitExceeded::class);
        $this->expectExceptionMessage(DataTooLong::KANJI);

        (new Generator)->encoding('utf-8')->style('dot')->generate(str_repeat('漢', 400));
    }

    public function testItRefusesTextOutsideTheEncoding(): void
    {
        $this->expectException(InvalidData::class);
        $this->expectExceptionMessage("The data cannot be encoded in ISO-8859-1. Call encoding('UTF-8') to encode any text.");

        (new Generator)->generate('✓');
    }

    public function testALogoRaisesTheErrorCorrectionToHighAndGrowsToTheSmallestVersionThatComposes(): void
    {
        $logo = Raster::picture('logo');

        $this->assertSame((string) (new Generator)->errorCorrection('H')->version(2)->mergeString($logo)->generate('hi'), (string) (new Generator)->mergeString($logo)->generate('hi'));
        $this->expectException(InvalidLogo::class);

        (new Generator)->errorCorrection('H')->version(1)->mergeString($logo)->generate('hi');
    }

    public function testALogoKeepsTheCallersLowerErrorCorrection(): void
    {
        $this->expectException(ScanLimitExceeded::class);
        $this->expectExceptionMessage('Logos scan reliably only at ErrorCorrection::High (ErrorCorrection::Low given).');

        (new Generator)->errorCorrection('L')->mergeString(Raster::picture('logo'))->generate(str_repeat('a', 32));
    }

    public function testALogoAboveTheShapeCapThrowsFromTheNaturalVersion(): void
    {
        $this->expectException(ScanLimitExceeded::class);
        $this->expectExceptionMessage('DotModule with a logo scans reliably on iPhone cameras up to version 11 (version 15 given).');

        (new Generator)->style('dot')->mergeString(Raster::picture('logo'))->generate(str_repeat('a', 200));
    }

    public function testItDropsABrandLogoThatWouldExceedTheScanLimit(): void
    {
        $invoice = Lightning::invoice(LightningTest::PICO);

        $this->assertStringContainsString('<image', (string) (new Generator)->lightning(LightningTest::COFFEE));
        $this->assertSame((string) (new Generator)->generate((string) $invoice), (string) (new Generator)->lightning(LightningTest::PICO));
        $this->assertSame((string) $invoice, Corpus::decoder(DecoderDriver::Php)->read((string) (new Generator)->format('png')->size(600)->margin(4)->lightning(LightningTest::PICO))->text);
        $this->assertStringContainsString('<image', (string) (new Generator)->ignoreScanLimits()->lightning(LightningTest::PICO));
    }

    public function testTheBuilderRendersPastAScanLimitOnlyWhenAsked(): void
    {
        $generator = (new Generator)->style('dot')->color(30, 58, 138);
        $text = str_repeat('a', 900);

        $this->assertStringContainsString('<svg', (string) (clone $generator)->ignoreScanLimits()->generate($text));
        $this->expectException(ScanLimitExceeded::class);

        $generator->generate($text);
    }

    public function testTheWorstGrowthStaysFast(): void
    {
        $start = hrtime(true);

        (new Generator)->format('png')->size(300)->mergeString(Raster::picture('logo'), .4)->generate('hello');

        $this->assertLessThan(5.0, (hrtime(true) - $start) / 1e9);
    }

    public function testItMergesAPathRelativeToTheBasePath(): void
    {
        $logo = Raster::picture('logo');

        file_put_contents(base_path().'/merge-logo.png', $logo);

        $this->assertSame((string) (new Generator)->mergeString($logo)->generate('hi'), (string) (new Generator)->merge('/merge-logo.png')->generate('hi'));

        unlink(base_path().'/merge-logo.png');
    }

    /**
     * @param  int<1, max>  $width
     * @param  int<1, max>  $height
     */
    #[DataProvider('aspects')]
    public function testItSizesTheMergedLogoFromTheOutputWidth(int $width, int $height): void
    {
        $file = tempnam(sys_get_temp_dir(), 'qr');

        file_put_contents($file, $this->rectangle($width, $height));

        $svg = (string) (new Generator)->margin(2)->merge($file, .3, true)->generate('hello');

        unlink($file);
        $extent = (int) Str::match('/viewBox="0 0 (\d+) /', $svg);

        $this->assertEqualsWithDelta([.3 * $extent, .3 * $extent * $height / $width], [(float) Str::match('/<image [^>]*width="([^"]+)"/', $svg), (float) Str::match('/<image [^>]*height="([^"]+)"/', $svg)], 1e-6);
    }

    #[DataProvider('rasters')]
    public function testItMergesOnEveryFormat(string $format): void
    {
        $this->assertNotSame((string) (new Generator)->format($format)->errorCorrection('H')->version(5)->generate('hi'), (string) (new Generator)->format($format)->mergeString(Raster::picture('logo'))->version(5)->generate('hi'));
    }

    public function testItFetchesAUrlMergeThroughRemoteImage(): void
    {
        $this->expectException(InvalidImage::class);
        $this->expectExceptionMessage('(host: 127.0.0.1)');

        (new Generator)->merge('http://127.0.0.1/logo.png', .3, true);
    }

    /**
     * @return array<string, array{int<1, max>, int<1, max>}>
     */
    public static function aspects(): array
    {
        return ['square' => [64, 64], '2:1' => [128, 64], '1:2' => [64, 128]];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rasters(): array
    {
        return ['png' => ['png'], 'eps' => ['eps']];
    }

    /**
     * @return array<string, array{Closure(Generator): Generator, Style}>
     */
    public static function mappings(): array
    {
        $stops = [new Stop(0, new Color(0, 0, 0)), new Stop(1, new Color(0, 0, 255))];
        $gradient = fn (string $type) => fn (Generator $generator) => $generator->color(255, 0, 0)->gradient('0', '0', '0', 0, 0, 255.0, $type);
        $shaped = fn (ModuleShape $module) => new Style(100, 0, $module, new ModuleEye($module));

        return [
            'size and margin' => [fn (Generator $generator) => $generator->size(200)->margin(2), new Style(200, 2, eye: new ModuleEye(new SquareModule))],
            'colour with alpha' => [fn (Generator $generator) => $generator->color(30, 64, 175, 90), self::style(new Fill(new Color(30, 64, 175, 230)))],
            'background colour' => [fn (Generator $generator) => $generator->backgroundColor(250, 250, 200, 100), self::style(new Fill(background: new Color(250, 250, 200)))],
            'eye colours' => [fn (Generator $generator) => $generator->eyeColor(1, 255, 0, 0, 0, 0, 255)->eyeColor(2, 0, 128, 0), self::style(new Fill(topRight: new EyeFill(new Color(255, 0, 0), new Color(0, 0, 255)), bottomLeft: new EyeFill(new Color(0, 128, 0), new Color(0, 0, 0))))],
            'vertical gradient' => [$gradient('VERTICAL'), self::style(new Fill(new LinearGradient($stops, 90)))],
            'horizontal gradient' => [$gradient('horizontal'), self::style(new Fill(new LinearGradient($stops, 0)))],
            'diagonal gradient' => [$gradient('diagonal'), self::style(new Fill(new LinearGradient($stops, 45)))],
            'inverse diagonal gradient' => [$gradient('inverse_diagonal'), self::style(new Fill(new LinearGradient($stops, -45)))],
            'radial gradient' => [$gradient('radial'), self::style(new Fill(new RadialGradient($stops)))],
            'dots' => [fn (Generator $generator) => $generator->style('dot', 0.3), $shaped(new DotModule(0.3))],
            'round' => [fn (Generator $generator) => $generator->style('round'), $shaped(new RoundedModule(0.25))],
            'a named package shape' => [fn (Generator $generator) => $generator->style('Leaf'), $shaped(new LeafModule)],
            'a shape object' => [fn (Generator $generator) => $generator->style(new LeafModule(0.5)), $shaped(new LeafModule(0.5))],
            'circle eyes' => [fn (Generator $generator) => $generator->style('dot')->eye('circle'), new Style(100, 0, new DotModule(0.5), new CircleEye)],
            'square eyes' => [fn (Generator $generator) => $generator->style('dot')->eye('SQUARE'), new Style(100, 0, new DotModule(0.5), new Eye)],
            'an eye object' => [fn (Generator $generator) => $generator->eye(new Eye(new RoundedFrame)), new Style(100, 0, eye: new Eye(new RoundedFrame))],
        ];
    }

    /**
     * @return array<string, array{Closure(Generator): mixed, class-string<InvalidArgumentException>, string}>
     */
    public static function invalid(): array
    {
        return [
            'unknown format' => [fn (Generator $generator) => $generator->format('pdf'), InvalidArgumentException::class, 'No renderer is registered for the pdf format.'],
            'colour channel' => [fn (Generator $generator) => $generator->color(256, 0, 0), InvalidArgumentException::class, 'The color channels must be between 0 and 255 (256, 0, 0, 255).'],
            'alpha' => [fn (Generator $generator) => $generator->backgroundColor(0, 0, 0, 101), InvalidArgumentException::class, 'The alpha must be from 0 to 100 (101).'],
            'eye number' => [fn (Generator $generator) => $generator->eyeColor(3, 0, 0, 0), InvalidArgumentException::class, '$eyeNumber must be 0, 1, or 2.  3 is not valid.'],
            'gradient type' => [fn (Generator $generator) => $generator->gradient(0, 0, 0, 0, 0, 0, 'spiral'), InvalidArgumentException::class, 'The gradient type must be vertical, horizontal, diagonal, inverse_diagonal or radial (spiral).'],
            'style name' => [fn (Generator $generator) => $generator->style('blob'), InvalidArgumentException::class, '$style must be square, dot, round, rounded, leaf, classy, classy-rounded, bars, connected-dots, diamond, gapped-square, heart, hexagon, plus, squircle, star, triangle, or varied-dots. blob is not a valid.'],
            'style size' => [fn (Generator $generator) => $generator->style('dot', 1), InvalidArgumentException::class, '$size must be between 0 and 1.  1 is not valid.'],
            'eye name' => [fn (Generator $generator) => $generator->eye('star'), InvalidArgumentException::class, '$style must be square or circle. star is not a valid eye style.'],
            'error correction' => [fn (Generator $generator) => $generator->errorCorrection('X'), InvalidArgumentException::class, 'The error correction must be L, M, Q or H (X).'],
            'version' => [fn (Generator $generator) => $generator->version(41), InvalidArgumentException::class, 'The encode options are invalid (version: 41, eci: none).'],
            'percentage at generate' => [fn (Generator $generator) => $generator->mergeString(Raster::picture('logo'), 1.1)->generate('x'), InvalidLogo::class, '$percentage must be less than 1'],
        ];
    }

    /**
     * @return array<string, array{Closure(Generator): Generator, string, string, EncodeOptions}>
     */
    public static function encodings(): array
    {
        return [
            'Latin-1 by default' => [fn (Generator $generator) => $generator, 'é', "\xE9", new EncodeOptions(ErrorCorrection::Low)],
            'UTF-8 with its ECI' => [fn (Generator $generator) => $generator->encoding('utf-8'), '✓', '✓', new EncodeOptions(ErrorCorrection::Low, eci: 26)],
            'Shift JIS Kanji' => [fn (Generator $generator) => $generator->encoding('shift-jis'), '漢字', '漢字', new EncodeOptions(ErrorCorrection::Low, Mode::Kanji)],
            'Shift JIS bytes for text Kanji mode cannot hold' => [fn (Generator $generator) => $generator->encoding('shift-jis'), '漢字〜', "\x8A\xBF\x8E\x9A\x81\x60", new EncodeOptions(ErrorCorrection::Low)],
            'GBK with its own ECI' => [fn (Generator $generator) => $generator->encoding('gbk'), '中', "\xD6\xD0", new EncodeOptions(ErrorCorrection::Low, eci: 31)],
            'GB18030 with its own ECI' => [fn (Generator $generator) => $generator->encoding('gb18030'), '中', "\xD6\xD0", new EncodeOptions(ErrorCorrection::Low, eci: 32)],
            'Shift JIS bytes with its ECI' => [fn (Generator $generator) => $generator->encoding('shift_jis'), '漢字', "\x8A\xBF\x8E\x9A", new EncodeOptions(ErrorCorrection::Low, eci: 20)],
        ];
    }

    protected static function style(Fill $fill = new Fill): Style
    {
        return new Style(100, 0, eye: new ModuleEye(new SquareModule), fill: $fill);
    }

    protected function encode(string $data, EncodeOptions $options = new EncodeOptions(ErrorCorrection::Low)): Matrix
    {
        return Encoders::make()->encode($data, $options);
    }

    /**
     * @param  int<1, max>  $width
     * @param  int<1, max>  $height
     */
    protected function rectangle(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);

        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    protected function render(Matrix $matrix, Style $style, string $format = 'svg'): string
    {
        return Renderers::for($format)->render($matrix, $style);
    }
}
