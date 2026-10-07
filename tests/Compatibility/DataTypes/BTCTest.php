<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Compatibility\DataTypes;

use DefectiveCode\QrCode\DataTypes\BTC;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\Compatibility\CompatibilityTestCase;

#[Group('compatibility')]
class BTCTest extends CompatibilityTestCase
{
    public function testItGeneratesAValidBtcQrcodeWithAnAddressAndAmount(): void
    {
        $btc = new BTC(...['btcaddress', 0.0034]);

        $properFormat = 'bitcoin:btcaddress?amount=0.0034';

        $this->assertEquals($properFormat, strval($btc));
    }

    public function testItGeneratesAValidBtcQrcodeWithAnAddressAmountAndLabel(): void
    {
        $btc = new BTC(...['btcaddress', 0.0034, ['label' => 'label']]);

        $properFormat = 'bitcoin:btcaddress?amount=0.0034&label=label';

        $this->assertEquals($properFormat, strval($btc));
    }

    public function testItGeneratesAValidBtcQrcodeWithAnAddressAmountLabelMessageAndReturnAddress(): void
    {
        $btc = new BTC(...[
            'btcaddress',
            0.0034,
            [
                'label' => 'label',
                'message' => 'message',
                'returnAddress' => 'https://www.returnaddress.com',
            ],
        ]);

        $properFormat = 'bitcoin:btcaddress?amount=0.0034&label=label&message=message&r='.urlencode('https://www.returnaddress.com');

        $this->assertEquals($properFormat, strval($btc));
    }
}
