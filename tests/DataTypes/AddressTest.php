<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes;

use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\DataTypes\Address;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;

class AddressTest extends TestCase
{
    public function testItWritesTheSevenStructuredLinesAndReadsThemBack(): void
    {
        $address = new Address('Max Muster & Söhne', 'Musterstrasse', '123', '8000', 'Seldwyla', 'CH');
        $box = new Address('Muster Stiftung', null, null, '3001', 'Bern', 'CH');

        $this->assertSame(['S', 'Max Muster & Söhne', 'Musterstrasse', '123', '8000', 'Seldwyla', 'CH'], $address->lines());
        $this->assertSame(['S', 'Muster Stiftung', '', '', '3001', 'Bern', 'CH'], $box->lines());
        $this->assertEquals($address, Address::fromLines($address->lines()));
        $this->assertEquals($box, Address::fromLines($box->lines()));
        $this->assertNull(Address::fromLines(['K', 'Muster Stiftung', '', '', '3001', 'Bern', 'CH']));
        $this->assertNull(Address::fromLines(['S', 'Muster Stiftung', '', '', '', 'Bern', 'CH']));
    }

    public function testItRejectsLongFieldsForeignCharactersAndBadCountries(): void
    {
        $this->assertThrows(fn () => new Address(str_repeat('a', 71), null, null, '8000', 'Seldwyla', 'CH'), InvalidPayload::class, 'The name must be 1 to 70 characters');
        $this->assertThrows(fn () => new Address('Ada', null, str_repeat('1', 17), '8000', 'Seldwyla', 'CH'), InvalidPayload::class, 'The building must be 1 to 16 characters');
        $this->assertThrows(fn () => new Address('Ada — Ltd', null, null, '8000', 'Seldwyla', 'CH'), InvalidPayload::class, 'The name contains characters outside the Swiss QR-bill Latin character set.');
        $this->assertThrows(fn () => new Address("Ada\nLovelace", null, null, '8000', 'Seldwyla', 'CH'), InvalidPayload::class, 'The name contains characters');
        $this->assertThrows(fn () => new Address('Ada', null, null, '8000', 'Seldwyla', 'Switzerland'), InvalidPayload::class, 'The country "Switzerland"');
        $this->assertThrows(fn () => new Address('Ada', null, null, '8000', 'Seldwyla', 'ZZ'), InvalidPayload::class, 'The country "ZZ"');
        $this->assertSame('XK', (new Address('Ada', null, null, '10000', 'Prishtina', 'XK'))->country);
        $this->assertSame('Ștefan € Ťažký', (new Address('Ștefan € Ťažký', null, null, '8000', 'Seldwyla', 'CH'))->name);
    }
}
