<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes\Checksums;

use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\DataTypes\Checksums\Mod10;

class Mod10Test extends TestCase
{
    /**
     * @see https://www.six-group.com/dam/download/banking-services/standardization/qr-bill/ig-qr-bill-v2.3-en.pdf QRR example
     */
    public function testItComputesTheQrReferenceCheckDigit(): void
    {
        $this->assertSame(7, Mod10::check('21000000000313947143000901'));
        $this->assertSame(0, Mod10::check(''));
    }
}
