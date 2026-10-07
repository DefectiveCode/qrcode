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
    }

    public function testItRejectsBadFieldsAndFallsBackToEmvcoForWhatItCannotModel(): void
    {
        $this->assertThrows(fn () => Pix::key('k', str_repeat('a', 26), 'BRASILIA'), InvalidPayload::class, 'The name must be 1 to 25 characters');
        $this->assertThrows(fn () => Pix::key('k', 'Fulano', 'São Paulo'), InvalidPayload::class);
        $this->assertThrows(fn () => Pix::key('k', 'Fulano', 'BRASILIA')->txid('not-alnum'), InvalidPayload::class);
        $this->assertThrows(fn () => Pix::key(str_repeat('k', 70), 'Fulano', 'BRASILIA')->description('four'), InvalidPayload::class, 'The description must be 1 to 3 characters');
        $this->assertThrows(fn () => Pix::key('k', 'Fulano', 'BRASILIA')->amount('1.234'), InvalidPayload::class);

        $dynamic = (string) Emvco::tags(['00' => '01', '01' => '12', 26 => ['00' => 'br.gov.bcb.pix', '25' => 'pix.example.com/qr/v2/abc'], 52 => '0000', 53 => '986', 58 => 'BR', 59 => 'Fulano', 60 => 'BRASILIA', 62 => ['05' => '***']]);

        $singleUse = Pix::key('k', 'Fulano', 'BRASILIA')->singleUse();

        $this->assertStringStartsWith('00020101021226', (string) $singleUse);
        $this->assertEquals($singleUse, Pix::parse((string) $singleUse));
        $this->assertEquals($singleUse, DataTypes::detect((string) Emvco::tags(['00' => '01', '01' => '12', 26 => ['01' => 'k', '00' => Pix::GUI], 52 => '0000', 53 => '986', 58 => 'BR', 59 => 'Fulano', 60 => 'BRASILIA', 62 => ['05' => '***']])));
        $this->assertEquals(Pix::key('k', 'Fulano', 'BRASILIA'), DataTypes::detect((string) Emvco::tags(['00' => '01', '01' => '11', 26 => ['00' => Pix::GUI, '01' => 'k'], 52 => '0000', 53 => '986', 58 => 'BR', 59 => 'Fulano', 60 => 'BRASILIA', 62 => ['05' => '***']])));
        $this->assertNull(Pix::parse($dynamic));
        $this->assertInstanceOf(Emvco::class, DataTypes::detect($dynamic));
    }
}
