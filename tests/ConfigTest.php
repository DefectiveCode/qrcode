<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests;

use stdClass;
use ValueError;
use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\DataTypes;
use DefectiveCode\QrCode\Encoder\Optimize;
use DefectiveCode\QrCode\Encoder\Render\Eyes;
use DefectiveCode\QrCode\Shared\Native\Binary;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Decoder\DecoderDriver;
use DefectiveCode\QrCode\Encoder\EncoderDriver;
use DefectiveCode\QrCode\Encoder\Render\Modules;
use DefectiveCode\QrCode\Exceptions\InvalidOptions;
use DefectiveCode\QrCode\Encoder\Render\SquareModule;
use DefectiveCode\QrCode\Tests\Fixtures\DataTypes\Note;

class ConfigTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv('QRCODE_OPTIMIZE_FOR');
        putenv('QRCODE_ENCODER');
        putenv('QRCODE_DECODER');
        putenv('QRCODE_METADATA=0');
        putenv('QRCODE_DOWNLOAD=0');
        putenv('QRCODE_NATIVE_LIBRARY');
        putenv('COMPOSER_DEV_MODE');

        parent::tearDown();
    }

    public function testItDefaultsToTheBuiltInDataTypes(): void
    {
        $this->assertSame(DataTypes::TYPES, Config::current()->dataTypes);
    }

    public function testItDefaultsToTheAutoEncoderAndTheBuiltInShapes(): void
    {
        $this->assertSame([EncoderDriver::Auto, Modules::BUILT_IN, Eyes::BUILT_IN], [Config::current()->encoder, Config::current()->modules, Config::current()->eyes]);
    }

    #[DataProvider('encoders')]
    public function testItReadsTheEncoderFromTheEnvironment(string $value): void
    {
        putenv("QRCODE_ENCODER={$value}");

        $this->assertSame(EncoderDriver::Php, Config::fromEnvironment()->encoder);
    }

    #[DataProvider('decoders')]
    public function testItReadsTheDecoderFromTheEnvironment(?string $value, DecoderDriver $expected): void
    {
        putenv($value === null ? 'QRCODE_DECODER' : "QRCODE_DECODER={$value}");

        $this->assertSame($expected, Config::fromEnvironment()->decoder);
    }

    /**
     * @return array<string, array{?string, DecoderDriver}>
     */
    public static function decoders(): array
    {
        return [
            'unset' => [null, DecoderDriver::Auto],
            'php' => ['php', DecoderDriver::Php],
            'NATIVE' => ['NATIVE', DecoderDriver::Native],
        ];
    }

    public function testItRejectsAnUnknownDecoder(): void
    {
        putenv('QRCODE_DECODER=zxing');

        $this->expectException(ValueError::class);

        Config::fromEnvironment();
    }

    public function testItStampsMetadataUnlessTheEnvironmentTurnsItOff(): void
    {
        $read = function (?string $value): bool {
            putenv($value === null ? 'QRCODE_METADATA' : "QRCODE_METADATA={$value}");

            return Config::fromEnvironment()->metadata;
        };

        $this->assertSame([true, false, false, true], array_map($read, [null, '0', 'false', '1']));
    }

    public function testItDefaultsToDownloadingTheNativeLibraryFromTheCdnOnFirstUse(): void
    {
        $config = new Config;

        $this->assertSame([null, true, Binary::URL, 2], [$config->library, $config->download, $config->downloadUrl, $config->downloadTimeout]);
    }

    public function testItDownloadsUnlessTheEnvironmentOrAComposerRunTurnsItOff(): void
    {
        $read = function (?string $value, ?string $composer = null): bool {
            putenv($value === null ? 'QRCODE_DOWNLOAD' : "QRCODE_DOWNLOAD={$value}");
            putenv($composer === null ? 'COMPOSER_DEV_MODE' : "COMPOSER_DEV_MODE={$composer}");

            return Config::fromEnvironment()->download;
        };

        $this->assertSame([true, false, false, true, false, false], [$read(null), $read('0'), $read('false'), $read('1'), $read(null, '1'), $read(null, '0')]);
    }

    public function testItReadsTheLibraryPathFromTheEnvironment(): void
    {
        putenv('QRCODE_NATIVE_LIBRARY=/opt/libqrcode.so');

        $this->assertSame('/opt/libqrcode.so', Config::fromEnvironment()->library);
    }

    public function testItRejectsAnUnknownDownloadValue(): void
    {
        putenv('QRCODE_DOWNLOAD=ture');

        $this->expectException(ValueError::class);
        $this->expectExceptionMessage('"ture" is not a valid QRCODE_DOWNLOAD value.');

        Config::fromEnvironment();
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    #[DataProvider('invalidRegistries')]
    public function testItRejectsAnEntryNoGeneratorCallCanReach(array $settings, string $message): void
    {
        $this->expectException(InvalidOptions::class);
        $this->expectExceptionMessage($message);

        Config::current()->with(...$settings);
    }

    public function testItSwapsTheCurrentConfigAndRebuildsThroughTheConstructor(): void
    {
        $config = Config::current()->with(dataTypes: ['note' => Note::class]);

        Config::use($config);

        $this->assertSame($config, Config::current());
        $this->assertSame(['note' => Note::class], Config::current()->dataTypes);
    }

    /**
     * @param  array<string, string>  $dataTypes
     */
    #[DataProvider('invalid')]
    public function testItRejectsAnInvalidDataTypeName(array $dataTypes, string $name): void
    {
        $this->expectException(InvalidOptions::class);
        $this->expectExceptionMessage("The data type \"{$name}\" needs a lowercase alphanumeric name starting with a letter and a class extending DataType.");

        /** @phpstan-ignore argument.type */
        new Config(dataTypes: $dataTypes);
    }

    /**
     * @param  array<array-key, mixed>  $overrides
     */
    #[DataProvider('invalidLogos')]
    public function testItRejectsAnInvalidTypeLogoOverride(array $overrides, string $key): void
    {
        $this->expectException(InvalidOptions::class);
        $this->expectExceptionMessage("The type logo override \"{$key}\" needs a lowercase type name");

        Config::current()->with(typeLogoOverrides: $overrides);
    }

    public function testItKeepsTheOtherSettingsWhenChangingOne(): void
    {
        Config::use(Config::current()->with(dataTypes: ['note' => Note::class], typeLogoOverrides: ['note' => false]));

        $config = Config::current()->with(typeLogos: false);

        $this->assertFalse($config->typeLogos);
        $this->assertSame(['note' => Note::class], $config->dataTypes);
        $this->assertSame(['note' => false], $config->typeLogoOverrides);
        $this->assertTrue(Config::current()->typeLogos);
    }

    public function testWithRevalidates(): void
    {
        $this->expectException(InvalidOptions::class);

        Config::current()->with(dataTypes: ['x' => stdClass::class]);
    }

    #[DataProvider('optimizations')]
    public function testItReadsTheOptimizationFromTheEnvironment(?string $value, Optimize $expected): void
    {
        putenv($value === null ? 'QRCODE_OPTIMIZE_FOR' : "QRCODE_OPTIMIZE_FOR={$value}");

        $this->assertSame($expected, Config::fromEnvironment()->optimizeFor);
    }

    public function testItRejectsAFalsyButUnknownEncoder(): void
    {
        putenv('QRCODE_ENCODER=0');

        $this->expectException(ValueError::class);

        Config::fromEnvironment();
    }

    public function testItRejectsAnUnknownMetadataValue(): void
    {
        putenv('QRCODE_METADATA=ture');

        $this->expectException(ValueError::class);
        $this->expectExceptionMessage('"ture" is not a valid QRCODE_METADATA value.');

        Config::fromEnvironment();
    }

    #[DataProvider('unknownOptimizations')]
    public function testItRejectsAnUnknownOptimization(string $value): void
    {
        putenv("QRCODE_OPTIMIZE_FOR={$value}");

        $this->expectException(ValueError::class);

        Config::fromEnvironment();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function encoders(): array
    {
        return [
            'php' => ['php'],
            'PHP' => ['PHP'],
        ];
    }

    /**
     * @return array<string, array{?string, Optimize}>
     */
    public static function optimizations(): array
    {
        return [
            'unset' => [null, Optimize::Size],
            'speed' => ['speed', Optimize::Speed],
            'SPEED' => ['SPEED', Optimize::Speed],
            'Size' => ['Size', Optimize::Size],
            'empty' => ['', Optimize::Size],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unknownOptimizations(): array
    {
        return [
            'smallest' => ['smallest'],
            'zero' => ['0'],
        ];
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidRegistries(): array
    {
        return [
            'a module that is not a shape' => [['modules' => ['x' => stdClass::class]], 'The module shape "x" must be an object or class name implementing ModuleShape.'],
            'a shape name with capitals' => [['modules' => ['Rounded-Inner' => SquareModule::class]], 'The shape name "Rounded-Inner" must be lowercase'],
            'an eye that is not a shape' => [['eyes' => ['x' => SquareModule::class]], 'The eye shape "x" must be an object or class name implementing EyeShape.'],
            'a data type named after a Generator method' => [['dataTypes' => ['size' => Note::class]], 'The data type "size" has the name of a Generator method, so the Generator can never call it.'],
        ];
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function invalid(): array
    {
        return [
            'space in name' => [['Bad Name' => Note::class], 'Bad Name'],
            'not a data type' => [['x' => stdClass::class], 'x'],
        ];
    }

    /**
     * @return array<string, array{array<array-key, mixed>, string}>
     */
    public static function invalidLogos(): array
    {
        return [
            'space in key' => [['Bad Key' => false], 'Bad Key'],
            'not a logo' => [['x' => 42], 'x'],
        ];
    }
}
