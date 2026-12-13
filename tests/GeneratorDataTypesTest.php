<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests;

use BadMethodCallException;
use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\DataTypes;
use DefectiveCode\QrCode\Generator;
use DefectiveCode\QrCode\DataTypes\BTC;
use DefectiveCode\QrCode\DataTypes\EPC;
use DefectiveCode\QrCode\DataTypes\Geo;
use DefectiveCode\QrCode\DataTypes\SMS;
use DefectiveCode\QrCode\DataTypes\Url;
use DefectiveCode\QrCode\DataTypes\WiFi;
use DefectiveCode\QrCode\DataTypes\Brand;
use DefectiveCode\QrCode\DataTypes\Email;
use DefectiveCode\QrCode\DataTypes\Crypto;
use DefectiveCode\QrCode\Encoder\Encoders;
use DefectiveCode\QrCode\DataTypes\Address;
use DefectiveCode\QrCode\DataTypes\Currency;
use DefectiveCode\QrCode\DataTypes\DataType;
use DefectiveCode\QrCode\Encoder\Render\Style;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\DataTypes\PhoneNumber;
use DefectiveCode\QrCode\DataTypes\SwissQrBill;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Exceptions\DataTooLong;
use DefectiveCode\QrCode\Exceptions\InvalidLogo;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Encoder\Render\ModuleEye;
use DefectiveCode\QrCode\Encoder\Render\Renderers;
use DefectiveCode\QrCode\Tests\DataTypes\CryptoTest;
use DefectiveCode\QrCode\Encoder\Render\SquareModule;

class GeneratorDataTypesTest extends TestCase
{
    /**
     * @param  array<array-key, mixed>  $arguments
     */
    #[DataProvider('types')]
    public function testItCallsADataTypeByNameWithItsArguments(string $method, array $arguments, DataType $payload): void
    {
        Config::use(Config::current()->with(typeLogos: false));

        $this->assertEquals((new Generator)->generate((string) $payload), (new Generator)->{$method}(...$arguments));
    }

    public function testItRejectsAnUnknownMethod(): void
    {
        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessage('Call to undefined method DefectiveCode\QrCode\Generator::notReal()');

        (new Generator)->__call('notReal', []);
    }

    public function testItEncodesEpcInUtf8AtUnboostedMediumWithoutAnEci(): void
    {
        $payload = (string) new EPC('Müller GmbH', 'DE71110220330123456789', amount: '12.30');
        $matrix = Encoders::make()->encode($payload, new EncodeOptions(ErrorCorrection::Medium, boostErrorCorrection: false));
        $expected = Renderers::for('svg')->render($matrix, new Style(100, 0, eye: new ModuleEye(new SquareModule)));

        $this->assertSame($expected, (string) (new Generator)->EPC('Müller GmbH', 'DE71110220330123456789', amount: '12.30'));
        $this->assertSame($expected, (string) (new Generator)->encoding('UTF-8')->EPC('Müller GmbH', 'DE71110220330123456789', amount: '12.30'));
    }

    public function testItDrawsTheSwissCrossAtUnboostedMediumWhateverTheCallerChose(): void
    {
        $bill = SwissQrBill::creditor('CH4431999123000889012', new Address('Max Muster & Söhne', 'Musterstrasse', '123', '8000', 'Seldwyla', 'CH'), '210000000003139471430009017');
        $matrix = Encoders::make()->encode((string) $bill, new EncodeOptions(ErrorCorrection::Medium, boostErrorCorrection: false));
        $expected = Renderers::for('svg')->render($matrix, new Style(100, 0, eye: new ModuleEye(new SquareModule), logo: SwissQrBill::overlay(), ignoreScanLimits: true));

        $this->assertSame($expected, (string) (new Generator)->errorCorrection('L')->swissQrBill('CH4431999123000889012', new Address('Max Muster & Söhne', 'Musterstrasse', '123', '8000', 'Seldwyla', 'CH'), reference: '210000000003139471430009017'));
    }

    public function testItComposesTheLongestSwissBillAtVersion25(): void
    {
        $address = fn (string $character, string $town) => new Address(str_repeat($character, 70), str_repeat($character, 70), str_repeat('1', 16), str_repeat('9', 16), str_repeat($town, 35), 'CH');

        $svg = (string) (new Generator)->swissQrBill('CH4431999123000889012', $address('é', 'é'), 'CHF', '999999999.99', $address('ü', 'u'), '210000000003139471430009017', str_repeat('m', 70), '//'.str_repeat('b', 68));

        $this->assertStringContainsString('viewBox="0 0 117 117"', $svg);
    }

    public function testItRefusesAMergedLogoOverAMandatedOverlay(): void
    {
        $this->expectException(InvalidLogo::class);
        $this->expectExceptionMessage('The SwissQrBill data type requires its own logo, so it cannot be combined with merge() or mergeString().');

        (new Generator)->mergeString(Raster::picture('logo'))->swissQrBill('CH4431999123000889012', new Address('Max Muster', null, null, '8000', 'Seldwyla', 'CH'), reference: '210000000003139471430009017');
    }

    public function testItAddsTheBrandLogoAtHigh(): void
    {
        $payload = (string) new Crypto(Currency::Ethereum, CryptoTest::EIP55);
        $branded = (string) (new Generator)->crypto(Currency::Ethereum, CryptoTest::EIP55);

        $this->assertStringContainsString('<image', $branded);
        $this->assertSame((string) (new Generator)->mergeString(Raster::picture('logo'))->generate($payload), (string) (new Generator)->mergeString(Raster::picture('logo'))->crypto(Currency::Ethereum, CryptoTest::EIP55));
        $this->assertSame((string) (new Generator)->errorCorrection('L')->generate($payload), (string) (new Generator)->errorCorrection('L')->crypto(Currency::Ethereum, CryptoTest::EIP55));

        Config::use(Config::current()->with(typeLogos: false));

        $this->assertSame((string) (new Generator)->generate($payload), (string) (new Generator)->crypto(Currency::Ethereum, CryptoTest::EIP55));
        $this->assertNotSame($branded, (string) (new Generator)->crypto(Currency::Ethereum, CryptoTest::EIP55));
    }

    public function testItDropsTheBrandToFitTheChosenVersion(): void
    {
        $fixed = (new Generator)->version(2);
        $payload = (string) new BTC('btcaddress');

        $this->assertStringContainsString('<image', (string) (new Generator)->version(3)->BTC('btcaddress'));
        $this->assertSame((string) $fixed->generate($payload), (string) $fixed->BTC('btcaddress'));
        $this->assertThrows(fn () => $fixed->errorCorrection('H')->BTC('btcaddress'), DataTooLong::class);
    }

    public function testItDropsAnOptionalBrandThatOverlapsAFinder(): void
    {
        Config::use(Config::current()->with(typeLogoOverrides: ['btc' => Brand::Bitcoin->logo(0.6)]));
        $payload = (string) new BTC('btcaddress');
        $fixed = (new Generator)->version(3)->errorCorrection('H')->ignoreScanLimits();

        $this->assertSame((string) (new Generator)->generate($payload), (string) (new Generator)->BTC('btcaddress'));
        $this->assertSame((string) $fixed->generate($payload), (string) $fixed->BTC('btcaddress'));
    }

    public function testItResolvesEveryBuiltInType(): void
    {
        $this->assertTrue(collect(DataTypes::TYPES)->every(fn (string $class, string $name) => DataTypes::named(strtoupper($name)) === $class));
    }

    /**
     * @return array<string, array{string, array<array-key, mixed>, DataType}>
     */
    public static function types(): array
    {
        return [
            'btc' => ['btc', ['btcaddress', 0.0034], new BTC('btcaddress', 0.0034)],
            'BTC' => ['BTC', ['btcaddress', 0.0034, ['label' => 'label']], new BTC('btcaddress', 0.0034, ['label' => 'label'])],
            'Btc' => ['Btc', ['btcaddress'], new BTC('btcaddress')],
            'wifi' => ['wifi', [['ssid' => 'Cafe', 'encryption' => 'WPA', 'password' => 'secret']], new WiFi(['ssid' => 'Cafe', 'encryption' => 'WPA', 'password' => 'secret'])],
            'WiFi' => ['WiFi', [['ssid' => 'Cafe']], new WiFi(['ssid' => 'Cafe'])],
            'sms with an integer number' => ['SMS', [5555555555, 'x'], new SMS('5555555555', 'x')],
            'phonenumber with an integer' => ['phoneNumber', [5555555555], new PhoneNumber('5555555555')],
            'named arguments' => ['email', ['address' => 'ada@example.com', 'subject' => 'Hi'], new Email('ada@example.com', 'Hi')],
            'geo' => ['geo', [51.5, -0.12], new Geo(51.5, -0.12)],
            'url' => ['url', ['https://defectivecode.com'], new Url('https://defectivecode.com')],
        ];
    }
}
