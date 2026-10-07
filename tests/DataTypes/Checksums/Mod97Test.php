<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes\Checksums;

use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\DataTypes\Checksums\Mod97;

class Mod97Test extends TestCase
{
    /**
     * @see https://www.europeanpaymentscouncil.eu/document-library/guidance-documents/quick-response-code-guidelines-enable-data-capture-initiation EPC069-12 v3.0 §2.3
     */
    public function testItValidatesTheEpcExampleIbansAndReference(): void
    {
        $this->assertTrue(Mod97::valid('DE71110220330123456789'));
        $this->assertTrue(Mod97::valid('FR1420041010050500013M02606'));
        $this->assertTrue(Mod97::reference('RF18539007547034'));
    }

    public function testItRejectsATypoOrMalformedValue(): void
    {
        $this->assertFalse(Mod97::valid('DE71110220330123456788'));
        $this->assertFalse(Mod97::valid('de71110220330123456789'));
        $this->assertFalse(Mod97::valid("DE71110220330123456789\n"));
        $this->assertFalse(Mod97::reference("RF18539007547034\n"));
        $this->assertFalse(Mod97::reference('RF18539007547035'));
        $this->assertFalse(Mod97::reference('XX18539007547034'));
    }
}
