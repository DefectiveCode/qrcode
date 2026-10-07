<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests;

use DateTimeImmutable;
use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\DataTypes;
use DefectiveCode\QrCode\DataTypes\BTC;
use DefectiveCode\QrCode\DataTypes\EPC;
use DefectiveCode\QrCode\DataTypes\Geo;
use DefectiveCode\QrCode\DataTypes\SMS;
use DefectiveCode\QrCode\DataTypes\Upi;
use DefectiveCode\QrCode\DataTypes\Url;
use DefectiveCode\QrCode\DataTypes\WiFi;
use DefectiveCode\QrCode\DataTypes\Email;
use DefectiveCode\QrCode\DataTypes\VCard;
use DefectiveCode\QrCode\DataTypes\MeCard;
use DefectiveCode\QrCode\DataTypes\Calendar;
use DefectiveCode\QrCode\DataTypes\PhoneNumber;
use DefectiveCode\QrCode\DataTypes\OneTimePassword;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;
use DefectiveCode\QrCode\Tests\Fixtures\DataTypes\Memo;
use DefectiveCode\QrCode\Tests\Fixtures\DataTypes\Note;
use DefectiveCode\QrCode\Tests\Fixtures\DataTypes\Greedy;
use DefectiveCode\QrCode\Tests\Fixtures\DataTypes\StrictWiFi;

class DataTypesTest extends TestCase
{
    public function testItNamesARegisteredTypeCaseInsensitively(): void
    {
        DataTypes::register('Note', Note::class);

        $this->assertSame(Note::class, DataTypes::named('NOTE'));
        $this->assertSame(Note::class, DataTypes::named('note'));
        $this->assertNull(DataTypes::named('notReal'));
    }

    public function testTearDownRestoresTheDefaults(): void
    {
        $this->assertSame(DataTypes::TYPES, Config::current()->dataTypes);
    }

    public function testItDetectsCustomTypesInRegistrationOrder(): void
    {
        DataTypes::register('note', Note::class);
        DataTypes::register('memo', Memo::class);

        $this->assertEquals(new Note('hi'), DataTypes::detect('NOTE:hi'));
        $this->assertEquals(new Memo(''), DataTypes::detect('NOTE:'));
        $this->assertNull(DataTypes::detect('hello'));
    }

    public function testSettersReturnANewValidatedInstance(): void
    {
        $a = Note::of('a');
        $b = $a->text('b')->author('Ada');

        $this->assertSame('NOTE:a', (string) $a);
        $this->assertNull($a->author);
        $this->assertEquals(new Note('b', 'Ada'), $b);

        $this->expectException(InvalidPayload::class);

        $a->text('');
    }

    public function testItNamesTheBuiltInsCaseInsensitively(): void
    {
        $this->assertSame(BTC::class, DataTypes::named('btc'));
        $this->assertSame(BTC::class, DataTypes::named('BTC'));
        $this->assertSame(WiFi::class, DataTypes::named('wifi'));
        $this->assertSame(WiFi::class, DataTypes::named('wiFi'));
        $this->assertSame(SMS::class, DataTypes::named('sms'));
        $this->assertSame(PhoneNumber::class, DataTypes::named('phonenumber'));
        $this->assertSame(OneTimePassword::class, DataTypes::named('onetimepassword'));
    }

    public function testItDetectsEachBuiltInFromItsOwnPayload(): void
    {
        collect([
            new MeCard('Ada', 'Lovelace', phones: ['555']),
            new VCard('Ada', 'Lovelace', emails: ['ada@example.com']),
            new Calendar('Launch', new DateTimeImmutable('2026-10-06 18:00Z')),
            new EPC('Ada', 'FR1420041010050500013M02606', amount: '1.00'),
            new Email('a@b.com', 'Hi'),
            new PhoneNumber('555'),
            new SMS('555', 'hi'),
            new Geo(1, 2),
            new WiFi(['ssid' => 'Home', 'password' => 'p;w']),
            new OneTimePassword('JBSWY3DPEHPK3PXP', 'alice@google.com', 'Example'),
            new Upi('shop@okaxis', 'Shop', '10.50'),
            new BTC('btcaddress', 0.0034),
            new Url('https://example.com/a?q=a%20b'),
        ])->each(fn ($type) => $this->assertEquals($type, DataTypes::detect((string) $type)));

        $this->assertInstanceOf(BTC::class, DataTypes::detect('bitcoin:anything?amount=x&r=y'));
        $this->assertNull(DataTypes::detect("BCD\n002\n1\nSCT\n\nAda\nFR1420041010050500013M02607"));
        $this->assertNull(DataTypes::detect('mailto:foo'));
        $this->assertNull(DataTypes::detect('hello'));
        $this->assertNull(DataTypes::detect('javascript:alert(1)'));
    }

    public function testDetectNeverThrowsOnAnOversizedQuery(): void
    {
        $this->assertEquals(new Email('a@b.com'), DataTypes::detect('mailto:a@b.com?'.str_repeat('a&', 1001)));
    }

    public function testAnOverriddenBuiltInKeepsItsSlotAndCustomTypesComeBeforeTheCatchAlls(): void
    {
        DataTypes::register('wifi', StrictWiFi::class);
        DataTypes::register('greedy', Greedy::class);

        $this->assertSame(StrictWiFi::class, DataTypes::named('wifi'));
        $this->assertInstanceOf(StrictWiFi::class, DataTypes::detect('WIFI:S:Home;;'));
        $this->assertInstanceOf(Greedy::class, DataTypes::detect('bitcoin:addr?'));
        $this->assertInstanceOf(Greedy::class, DataTypes::detect('https://example.com'));
        $this->assertInstanceOf(Url::class, DataTypes::detect('http://example.com'));
    }

    public function testOnlyEpcAndSwissQrBillDeclareAnEncodingAndErrorCorrection(): void
    {
        collect(DataTypes::TYPES)->except(['epc', 'swissqrbill'])->each(function (string $class): void {
            $this->assertNull($class::encoding());
            $this->assertNull($class::errorCorrection());
            $this->assertNull($class::overlay());
        });

        $this->assertNull(EPC::overlay());

        $this->assertNull(Email::to('a@b.com')->logo());
    }
}
