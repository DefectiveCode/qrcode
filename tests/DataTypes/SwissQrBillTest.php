<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes;

use DefectiveCode\QrCode\DataTypes;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\DataTypes\Address;
use DefectiveCode\QrCode\DataTypes\SwissQrBill;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;

/**
 * @see https://www.six-group.com/dam/download/banking-services/standardization/qr-bill/ig-qr-bill-v2.3-en.pdf Annex A
 */
class SwissQrBillTest extends TestCase
{
    public const array ULTIMATE_CREDITOR = ['', '', '', '', '', '', ''];

    public function testItBuildsTheImplementationGuidelineExamplesByteForByte(): void
    {
        $company = new Address('Max Muster & Söhne (sample company)', 'Musterstrasse', '123', '8000', 'Seldwyla', 'CH');
        $simon = new Address('Simon Muster', 'Musterstrasse', '1', '8000', 'Seldwyla', 'CH');
        $sarah = new Address('Sarah Beispiel', 'Musterstrasse', '1', '8000', 'Seldwyla', 'CH');

        collect([
            [
                SwissQrBill::creditor('CH6431961000004421557', $company, '000008207791225857421286694')->amount(50)->debtor($simon)->message('Payment of travel'),
                ['SPC', '0200', '1', 'CH6431961000004421557', 'S', 'Max Muster & Söhne (sample company)', 'Musterstrasse', '123', '8000', 'Seldwyla', 'CH', ...self::ULTIMATE_CREDITOR, '50.00', 'CHF', 'S', 'Simon Muster', 'Musterstrasse', '1', '8000', 'Seldwyla', 'CH', 'QRR', '000008207791225857421286694', 'Payment of travel', 'EPD'],
            ],
            [
                SwissQrBill::creditor('CH5204835012345671000', new Address('Muster Stiftung (sample foundation)', 'P.O. Box', null, '3001', 'Bern', 'CH')),
                ['SPC', '0200', '1', 'CH5204835012345671000', 'S', 'Muster Stiftung (sample foundation)', 'P.O. Box', '', '3001', 'Bern', 'CH', ...self::ULTIMATE_CREDITOR, '', 'CHF', '', '', '', '', '', '', '', 'NON', '', '', 'EPD'],
            ],
            [
                SwissQrBill::creditor('CH5800791123000889012', new Address('Max Muster & Söhne', 'Musterstrasse', '123', '9490', 'Vaduz', 'LI'))->amount('199.95')->debtor($sarah)->reference('RF18539007547034'),
                ['SPC', '0200', '1', 'CH5800791123000889012', 'S', 'Max Muster & Söhne', 'Musterstrasse', '123', '9490', 'Vaduz', 'LI', ...self::ULTIMATE_CREDITOR, '199.95', 'CHF', 'S', 'Sarah Beispiel', 'Musterstrasse', '1', '8000', 'Seldwyla', 'CH', 'SCOR', 'RF18539007547034', '', 'EPD'],
            ],
            [
                SwissQrBill::creditor('CH5800791123000889012', new Address('Max Muster & Söhne', 'Musterstrasse', '123', '8000', 'Seldwyla', 'CH'))->amount(199.95)->debtor(new Address('Sarah Beispiel', 'Musterstrasse', '1', '78462', 'Konstanz', 'DE'))->reference('RF18539007547034'),
                ['SPC', '0200', '1', 'CH5800791123000889012', 'S', 'Max Muster & Söhne', 'Musterstrasse', '123', '8000', 'Seldwyla', 'CH', ...self::ULTIMATE_CREDITOR, '199.95', 'CHF', 'S', 'Sarah Beispiel', 'Musterstrasse', '1', '78462', 'Konstanz', 'DE', 'SCOR', 'RF18539007547034', '', 'EPD'],
            ],
        ])->each(function (array $example): void {
            $this->assertSame(implode("\n", $example[1]), (string) $example[0]);
            $this->assertEquals($example[0], SwissQrBill::parse((string) $example[0]));
            $this->assertEquals($example[0], SwissQrBill::parse(implode("\r\n", $example[1])));
            $this->assertEquals($example[0], DataTypes::detect((string) $example[0]));
        });
    }

    public function testItCarriesBillInformationAfterTheTrailer(): void
    {
        $bill = SwissQrBill::creditor('CH4431999123000889012', new Address('Max Muster & Söhne (sample company)', 'Musterstrasse', '123', '8000', 'Seldwyla', 'CH'), '210000000003139471430009017')
            ->amount('1949.75')
            ->message('Order from 15.10.2020')
            ->billInformation('//S1/10/1234/11/201021/30/102673386/32/7.7/40/0:30');

        $this->assertStringEndsWith("\nQRR\n210000000003139471430009017\nOrder from 15.10.2020\nEPD\n//S1/10/1234/11/201021/30/102673386/32/7.7/40/0:30", (string) $bill);
        $this->assertEquals($bill, SwissQrBill::parse((string) $bill));
        $this->assertNull(SwissQrBill::parse((string) $bill."\neBill/B/simon.muster@example.com"));
    }

    public function testItDeclaresUtf8MediumAndTheMandatedSwissCross(): void
    {
        $overlay = SwissQrBill::overlay();

        $this->assertSame('UTF-8', SwissQrBill::encoding());
        $this->assertSame(ErrorCorrection::Medium, SwissQrBill::errorCorrection());
        $this->assertTrue($overlay->svg);
        $this->assertSame([7 / 46, 0], [$overlay->scale, $overlay->padding]);
        $this->assertStringContainsString('viewBox="0 0 19.8 19.8"', $overlay->image);
        $this->assertStringContainsString('SIC Ltd', (string) file_get_contents(dirname(__DIR__, 2).'/resources/logos/LICENSES.md'));
    }

    public function testItRejectsReferencesThatDoNotMatchTheIban(): void
    {
        $creditor = new Address('Max Muster', null, null, '8000', 'Seldwyla', 'CH');

        $this->assertThrows(fn () => SwissQrBill::creditor('CH6431961000004421557', $creditor), InvalidPayload::class, 'The reference ""');
        $this->assertThrows(fn () => SwissQrBill::creditor('CH6431961000004421557', $creditor, 'RF18539007547034'), InvalidPayload::class, 'The reference "RF18539007547034"');
        $this->assertThrows(fn () => SwissQrBill::creditor('CH6431961000004421557', $creditor, '000008207791225857421286695'), InvalidPayload::class);
        $this->assertThrows(fn () => SwissQrBill::creditor('CH5800791123000889012', $creditor)->reference('000008207791225857421286694'), InvalidPayload::class);
        $this->assertThrows(fn () => SwissQrBill::creditor('CH5800791123000889012', $creditor)->reference('RF18539007547035'), InvalidPayload::class);
        $this->assertThrows(fn () => SwissQrBill::creditor('CH5800791123000889012', $creditor)->reference('RF720191230100405JSH0438'), InvalidPayload::class, 'The reference "RF720191230100405JSH0438"');
    }

    public function testItRejectsBadIbansCurrenciesAmountsAndText(): void
    {
        $creditor = new Address('Max Muster', null, null, '8000', 'Seldwyla', 'CH');
        $bill = SwissQrBill::creditor('CH5204835012345671000', $creditor);

        $this->assertThrows(fn () => SwissQrBill::creditor('DE89370400440532013000', $creditor), InvalidPayload::class, 'must be a 21-character CH or LI IBAN');
        $this->assertThrows(fn () => SwissQrBill::creditor('CH5204835012345671001', $creditor), InvalidPayload::class);
        $this->assertThrows(fn () => $bill->currency('USD'), InvalidPayload::class, 'CHF or EUR (USD)');
        $this->assertThrows(fn () => $bill->amount('0.001'), InvalidPayload::class);
        $this->assertThrows(fn () => $bill->amount('1000000000'), InvalidPayload::class);
        $this->assertThrows(fn () => $bill->message("Line\nbreak"), InvalidPayload::class, 'The message contains characters');
        $this->assertThrows(fn () => $bill->message('Thanks 🙏'), InvalidPayload::class);
        $this->assertThrows(fn () => $bill->message(str_repeat('a', 100))->billInformation(str_repeat('b', 41)), InvalidPayload::class, 'The message and bill information must be 1 to 140 characters');
        $this->assertSame('EUR', $bill->currency('EUR')->message('Rechnung €')->currency);
    }

    public function testItEnforcesTheByteLimitTheReferenceAndTheBillInformationPrefix(): void
    {
        $wide = fn (string $character) => new Address(str_repeat($character, 70), str_repeat($character, 70), str_repeat('1', 16), str_repeat('9', 16), str_repeat($character, 35), 'CH');
        $creditor = new Address('Max Muster', null, null, '8000', 'Seldwyla', 'CH');

        $this->assertThrows(fn () => SwissQrBill::creditor('CH5204835012345671000', $wide('€'))->debtor($wide('€')), InvalidPayload::class, 'at most 997 bytes');
        $this->assertThrows(fn () => SwissQrBill::creditor('CH4431999123000889012', $creditor, str_repeat('0', 27)), InvalidPayload::class, 'The reference');
        $this->assertThrows(fn () => SwissQrBill::creditor('CH5204835012345671000', $creditor)->billInformation('S1/10/1234'), InvalidPayload::class, 'must start with //');
    }

    public function testItParsesStrictly(): void
    {
        $lines = explode("\n", (string) SwissQrBill::creditor('CH5800791123000889012', new Address('Max Muster', null, null, '8000', 'Seldwyla', 'CH'))->reference('RF18539007547034'));

        collect([
            [1, '0201'],
            [11, 'S'],
            [18, '1.234'],
            [19, 'USD'],
            [27, 'NON'],
            [28, 'RF18539007547035'],
            [30, 'XYZ'],
            [4, 'K'],
        ])->each(fn (array $change) => $this->assertNull(SwissQrBill::parse(implode("\n", array_replace($lines, [$change[0] => $change[1]]))), "line {$change[0]}"));

        $this->assertNull(SwissQrBill::parse(implode("\n", array_slice($lines, 0, 30))));
        $this->assertNull(SwissQrBill::parse(str_repeat("SPC\n", 100000)));
    }
}
