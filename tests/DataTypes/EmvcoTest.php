<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes;

use DefectiveCode\QrCode\DataTypes;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\DataTypes\Emvco;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;

class EmvcoTest extends TestCase
{
    /**
     * @see https://www.bcb.gov.br/content/estabilidadefinanceira/pix/Regulamento_Pix/II_ManualdePadroesparaIniciacaodoPix.pdf §2.6
     */
    public const string PIX = '00020126580014br.gov.bcb.pix0136123e4567-e12b-12d1-a456-4266554400005204000053039865802BR5913Fulano de Tal6008BRASILIA62070503***63041D3D';

    public function testItRoundTripsThePixManualExampleWithNestedTemplates(): void
    {
        $emvco = Emvco::parse(self::PIX);

        $this->assertEquals(
            new Emvco(['00' => '01', 26 => ['00' => 'br.gov.bcb.pix', '01' => '123e4567-e12b-12d1-a456-426655440000'], 52 => '0000', 53 => '986', 58 => 'BR', 59 => 'Fulano de Tal', 60 => 'BRASILIA', 62 => ['05' => '***']]),
            $emvco,
        );
        $this->assertSame(self::PIX, (string) $emvco);
        $this->assertEquals($emvco, Emvco::parse(substr(self::PIX, 0, -4).'1d3d'));
    }

    public function testItBuildsAnyProfileAndDetectsWhatNoPresetClaims(): void
    {
        $emvco = Emvco::tags(['00' => '01', '01' => '11', 26 => ['00' => 'A0000006150001', '01' => '000000', '02' => '12345678'], 52 => '0000', 53 => '458', 58 => 'MY', 59 => 'Merchant', 60 => 'Kuantan', 61 => '25000']);

        $this->assertStringEndsWith('6304', substr((string) $emvco, 0, -4));
        $this->assertEquals($emvco, DataTypes::detect((string) $emvco));
    }

    public function testItRejectsBadCrcsTagsAndLengths(): void
    {
        $this->assertNull(Emvco::parse(str_replace('Fulano', 'Fulana', self::PIX)));
        $this->assertNull(Emvco::parse(substr(self::PIX, 0, -8)));
        $this->assertNull(Emvco::parse(substr(self::PIX, 0, 10).'99'.substr(self::PIX, 12)));
        $this->assertNull(Emvco::parse(str_repeat('0', 100000)));
        $this->assertThrows(fn () => Emvco::tags(['00' => '01', 59 => str_repeat('a', 100)]), InvalidPayload::class, 'The EMVCo tag 59 needs');
        $this->assertThrows(fn () => Emvco::tags(['00' => '01', 59 => ['00' => 'x']]), InvalidPayload::class, 'The EMVCo tag 59 needs');
        $this->assertThrows(fn () => Emvco::tags(['00' => '01', 59 => "Line\nbreak"]), InvalidPayload::class);
        $this->assertThrows(fn () => Emvco::tags([59 => 'Name']), InvalidPayload::class, 'An EMVCo payload starts with tag 00');
        /** @phpstan-ignore argument.type */
        $this->assertThrows(fn () => Emvco::tags(['00' => '01', 26 => ['00' => ['01' => 'x']]]), InvalidPayload::class, 'The EMVCo tag 26 needs');
        /** @phpstan-ignore argument.type */
        $this->assertThrows(fn () => Emvco::tags(['00' => '01', 59 => 5]), InvalidPayload::class, 'The EMVCo tag 59 needs');
        $this->assertThrows(fn () => Emvco::tags(['00' => '01', 63 => 'ABCD']), InvalidPayload::class, 'An EMVCo payload starts with tag 00');
        $this->assertThrows(fn () => Emvco::tags(['00' => '02']), InvalidPayload::class, 'An EMVCo payload starts with tag 00');
        $this->assertThrows(fn () => Emvco::tags(['00' => '01', 26 => 'text']), InvalidPayload::class, 'The EMVCo tag 26 needs');
        $this->assertThrows(fn () => Emvco::tags(['00' => '01', 54 => 'ten']), InvalidPayload::class, 'The EMVCo tag 54 needs');
    }
}
