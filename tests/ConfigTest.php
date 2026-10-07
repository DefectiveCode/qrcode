<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests;

use stdClass;
use ValueError;
use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\DataTypes;
use DefectiveCode\QrCode\Encoder\Optimize;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Exceptions\InvalidOptions;
use DefectiveCode\QrCode\Tests\Fixtures\DataTypes\Note;

class ConfigTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv('QRCODE_OPTIMIZE_FOR');

        parent::tearDown();
    }

    public function testItDefaultsToTheBuiltInDataTypes(): void
    {
        $this->assertSame(DataTypes::TYPES, Config::current()->dataTypes);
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

    #[DataProvider('unknownOptimizations')]
    public function testItRejectsAnUnknownOptimization(string $value): void
    {
        putenv("QRCODE_OPTIMIZE_FOR={$value}");

        $this->expectException(ValueError::class);

        Config::fromEnvironment();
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
