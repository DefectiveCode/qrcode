<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes\Checksums;

use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\DataTypes\Checksums\Crc16;

class Crc16Test extends TestCase
{
    /**
     * @see https://reveng.sourceforge.io/crc-catalogue/16.htm#crc.cat.crc-16-ibm-3740
     * @see https://www.bcb.gov.br/content/estabilidadefinanceira/pix/Regulamento_Pix/II_ManualdePadroesparaIniciacaodoPix.pdf §2.6.3
     */
    public function testItMatchesTheCatalogueCheckAndThePixExample(): void
    {
        $this->assertSame('29B1', Crc16::ccittFalse('123456789'));
        $this->assertSame('1D3D', Crc16::ccittFalse('00020126580014br.gov.bcb.pix0136123e4567-e12b-12d1-a456-4266554400005204000053039865802BR5913Fulano de Tal6008BRASILIA62070503***6304'));
    }
}
