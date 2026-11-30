<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes;

use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\DataTypes\MeCard;

class MeCardTest extends TestCase
{
    public function testItWritesAndReadsAFullCard(): void
    {
        $card = MeCard::named('Ada', 'Lovelace')
            ->organization('Analytical Engines, Ltd.')
            ->title('Mathematician')
            ->phones('+44 20 7946 0000', '+44 20 7946 0001')
            ->emails('ada@example.com')
            ->url('https://example.com/ada')
            ->address('12 St James\'s Square; London')
            ->note('Notes: the engine');

        $this->assertSame(
            'MECARD:N:Lovelace,Ada;ORG:Analytical Engines\, Ltd.;TITLE:Mathematician;TEL:+44 20 7946 0000;TEL:+44 20 7946 0001;EMAIL:ada@example.com;URL:https\://example.com/ada;ADR:12 St James\'s Square\; London;NOTE:Notes\: the engine;;',
            (string) $card,
        );
        $this->assertEquals($card, MeCard::parse((string) $card));
    }

    public function testItReadsABizcardAndRejectsACardWithoutAName(): void
    {
        $this->assertEquals(
            new MeCard('Sean', 'Owen', 'Google', 'Software Engineer', ['+12125551212'], ['srowen@example.com'], address: '76 9th Avenue, New York, NY 10011'),
            MeCard::parse('BIZCARD:N:Sean;X:Owen;T:Software Engineer;C:Google;A:76 9th Avenue, New York, NY 10011;B:+12125551212;E:srowen@example.com;;'),
        );
        $this->assertNull(MeCard::parse('MECARD:TEL:555;;'));
        $this->assertNull(MeCard::parse("MECARD:N:x;URL:http://a\nb;;"));
    }
}
