<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes;

use DefectiveCode\QrCode\DataTypes;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\DataTypes\Emvco;
use DefectiveCode\QrCode\DataTypes\PromptPay;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;

/**
 * @see https://github.com/dtinth/promptpay-qr/blob/master/index.test.js
 */
class PromptPayTest extends TestCase
{
    public function testItMatchesThePromptPayQrReference(): void
    {
        $this->assertSame('00020101021129370016A000000677010111011300668012345675802TH530376463046197', (string) PromptPay::account('0801234567'));
        $this->assertSame('00020101021129370016A000000677010111021311111111111115802TH530376463047B5A', (string) PromptPay::account('1111111111111'));
        $this->assertSame('00020101021129370016A000000677010111021301234567890125802TH530376463040CBD', (string) PromptPay::account('0123456789012'));
        $this->assertStringContainsString('54044.22', (string) PromptPay::account('0801234567')->amount(4.22));
        $this->assertStringContainsString('01130066812345678', (string) PromptPay::account('0812345678'));
    }

    public function testItParsesAndDetectsItsOwnPayloads(): void
    {
        collect([PromptPay::account('0801234567'), PromptPay::account('1111111111111'), PromptPay::account('0812345678')->amount('4.22')])
            ->each(function (PromptPay $promptPay): void {
                $this->assertEquals($promptPay, PromptPay::parse((string) $promptPay));
                $this->assertEquals($promptPay, DataTypes::detect((string) $promptPay));
            });

        $this->assertEquals(PromptPay::account('0812345678'), DataTypes::detect((string) Emvco::tags(['00' => '01', '01' => '11', 29 => ['00' => PromptPay::AID, '01' => '0066812345678'], 53 => '764', 58 => 'TH'])));
        $this->assertEquals(PromptPay::account('0812345678'), DataTypes::detect((string) Emvco::tags(['00' => '01', '01' => '11', 29 => ['01' => '0066812345678', '00' => PromptPay::AID], 58 => 'TH', 53 => '764'])));
        $this->assertNull(PromptPay::parse('00020101021129390016A00000067701011103150123456789012345802TH530376463049781'));
    }

    public function testItRejectsAnInvalidAccountOrAmount(): void
    {
        $account = PromptPay::account('0801234567');

        $this->assertSame('0.01', $account->amount('000.01')->amount);
        $this->assertSame('9999999999.99', $account->amount('9999999999.99')->amount);
        $this->assertThrows(fn () => $account->amount('10000000000'), InvalidPayload::class);
        $this->assertThrows(fn () => PromptPay::account('080-123-4567'), InvalidPayload::class, 'The PromptPay account "080-123-4567"');
        $this->assertThrows(fn () => PromptPay::account('8012345678'), InvalidPayload::class);
        $this->assertThrows(fn () => PromptPay::account('0000000000'), InvalidPayload::class);
        $this->assertThrows(fn () => $account->amount(0), InvalidPayload::class);
    }
}
