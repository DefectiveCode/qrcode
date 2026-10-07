<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes;

use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\DataTypes\VCard;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;

class VCardTest extends TestCase
{
    public function testItWritesAndReadsAFullCard(): void
    {
        $card = VCard::named('Ada', 'Lovelace')
            ->organization('Analytical Engines, Ltd.')
            ->title('Mathematician')
            ->phones('+44 20 7946 0000', '+44 20 7946 0001')
            ->emails('ada@example.com')
            ->url('https://example.com/ada')
            ->address('12 St James\'s Square; London')
            ->note("Notes on the engine\nby A.A.L.");

        $this->assertSame(implode("\r\n", [
            'BEGIN:VCARD',
            'VERSION:3.0',
            'N:Lovelace;Ada;;;',
            'FN:Ada Lovelace',
            'ORG:Analytical Engines\, Ltd.',
            'TITLE:Mathematician',
            'TEL:+44 20 7946 0000',
            'TEL:+44 20 7946 0001',
            'EMAIL:ada@example.com',
            'URL:https://example.com/ada',
            'ADR:;;12 St James\'s Square\; London;;;;',
            'NOTE:Notes on the engine\nby A.A.L.',
            'END:VCARD',
        ]), (string) $card);
        $this->assertEquals($card, VCard::parse((string) $card));
    }

    public function testItReadsAThirdPartyCardAndRejectsOneWithoutAName(): void
    {
        $this->assertEquals(
            new VCard('Ada', 'Lovelace', phones: ['+44 20'], address: '12 Square, London, UK'),
            VCard::parse("BEGIN:VCARD\nVERSION:3.0\nN:Lovelace;Ada;;;\nTEL;TYPE=CELL:+44 20\nADR;TYPE=HOME:;;12 Square;London;;;UK\nEND:VCARD"),
        );
        $this->assertNull(VCard::parse("BEGIN:VCARD\r\nVERSION:3.0\r\nFN:Ada\r\nEND:VCARD"));
        $this->assertThrows(fn () => new VCard('A', 'B', url: "https://a\r\nTEL:999"), InvalidPayload::class, 'The url must not contain a line break.');
        $this->assertSame('NOTE:a\nb', explode("\r\n", (string) VCard::named('A', 'B')->note("a\rb"))[4]);
    }
}
