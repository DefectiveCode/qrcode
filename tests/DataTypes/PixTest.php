<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes;

use DefectiveCode\QrCode\DataTypes;
use DefectiveCode\QrCode\DataTypes\Pix;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\DataTypes\Emvco;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;

class PixTest extends TestCase
{
    public function testItBuildsTheManualExampleFromItsFields(): void
    {
        $pix = Pix::key('123e4567-e12b-12d1-a456-426655440000', 'Fulano de Tal', 'BRASILIA');

        $this->assertSame(EmvcoTest::PIX, (string) $pix);
        $this->assertEquals($pix, Pix::parse(EmvcoTest::PIX));
        $this->assertEquals($pix, DataTypes::detect(EmvcoTest::PIX));
    }

    public function testItRoundTripsAnAmountTxidAndDescription(): void
    {
        $pix = Pix::key('fulano@example.com', 'Fulano de Tal', 'BRASILIA')->amount(10.5)->txid('Pedido123')->description('Cafe');

        $this->assertStringContainsString('26480014br.gov.bcb.pix0118fulano@example.com0204Cafe', (string) $pix);
        $this->assertStringContainsString('540510.50', (string) $pix);
        $this->assertStringContainsString('62130509Pedido123', (string) $pix);
        $this->assertEquals($pix, Pix::parse((string) $pix));
        $this->assertEquals($pix, DataTypes::detect((string) $pix));
        $this->assertSame('0.01', $pix->amount('000.01')->amount);
        $this->assertSame('9999999999.99', $pix->amount('9999999999.99')->amount);
        $this->assertThrows(fn () => $pix->amount('10000000000'), InvalidPayload::class);
    }

    public function testItValidatesEveryKindOfKey(): void
    {
        collect(['12345678909', '00000000000191', '12ABC34501DE35', '+5561912345678', 'fulano@example.com', '123e4567-e12b-12d1-a456-426655440000'])
            ->each(fn (string $key) => $this->assertSame($key, Pix::key($key, 'Fulano', 'BRASILIA')->key));

        collect(['123.456.789-09', 'hello world', '12345678900', '00000000000190', '61912345678', 'Fulano@Example.com', '123E4567-E12B-12D1-A456-426655440000'])
            ->each(fn (string $key) => $this->assertThrows(fn () => Pix::key($key, 'Fulano', 'BRASILIA'), InvalidPayload::class));
    }

    public function testItRejectsBadFieldsAndFallsBackToEmvcoForWhatItCannotModel(): void
    {
        $key = 'fulano@example.com';

        $this->assertThrows(fn () => Pix::key($key, str_repeat('a', 26), 'BRASILIA'), InvalidPayload::class, 'The name must be 1 to 25 characters');
        $this->assertThrows(fn () => Pix::key($key, 'Fulano', 'São Paulo'), InvalidPayload::class);
        $this->assertThrows(fn () => Pix::key($key, 'Fulano', 'BRASILIA')->txid('not-alnum'), InvalidPayload::class);
        $this->assertThrows(fn () => Pix::key(str_repeat('k', 58).'@example.com', 'Fulano', 'BRASILIA')->description('four'), InvalidPayload::class, 'The description must be 1 to 3 characters');
        $this->assertThrows(fn () => Pix::key($key, 'Fulano', 'BRASILIA')->amount('1.234'), InvalidPayload::class);
        $this->assertThrows(fn () => Pix::key($key, 'Fulano', 'BRASILIA')->amount(1.235), InvalidPayload::class, 'The amount "1.235"');

        $dynamic = (string) Emvco::tags(['00' => '01', '01' => '12', 26 => ['00' => 'br.gov.bcb.pix', '25' => 'pix.example.com/qr/v2/abc'], 52 => '0000', 53 => '986', 58 => 'BR', 59 => 'Fulano', 60 => 'BRASILIA', 62 => ['05' => '***']]);

        $singleUse = Pix::key($key, 'Fulano', 'BRASILIA')->singleUse();

        $this->assertStringStartsWith('00020101021226', (string) $singleUse);
        $this->assertEquals($singleUse, Pix::parse((string) $singleUse));
        $this->assertEquals($singleUse, DataTypes::detect((string) Emvco::tags(['00' => '01', '01' => '12', 26 => ['01' => $key, '00' => Pix::GUI], 52 => '0000', 53 => '986', 58 => 'BR', 59 => 'Fulano', 60 => 'BRASILIA', 62 => ['05' => '***']])));
        $this->assertEquals(Pix::key($key, 'Fulano', 'BRASILIA'), DataTypes::detect((string) Emvco::tags(['00' => '01', '01' => '11', 26 => ['00' => Pix::GUI, '01' => $key], 52 => '0000', 53 => '986', 58 => 'BR', 59 => 'Fulano', 60 => 'BRASILIA', 62 => ['05' => '***']])));
        $this->assertNull(Pix::parse($dynamic));
        $this->assertInstanceOf(Emvco::class, DataTypes::detect($dynamic));
    }
}
