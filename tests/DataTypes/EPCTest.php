<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes;

use DefectiveCode\QrCode\DataTypes\EPC;
use DefectiveCode\QrCode\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;

class EPCTest extends TestCase
{
    /**
     * @see https://www.europeanpaymentscouncil.eu/document-library/guidance-documents/quick-response-code-guidelines-enable-data-capture-initiation EPC069-12 v3.0 §2.3
     */
    public function testItRendersTheV2ExampleInUtf8WithTwoDecimals(): void
    {
        $epc = EPC::payee("François D'Alsace S.A.", 'FR1420041010050500013M02606')->amount(12.3)->text('Client:Marie Louise La Lune');

        $this->assertSame("BCD\n002\n1\nSCT\n\nFrançois D'Alsace S.A.\nFR1420041010050500013M02606\nEUR12.30\n\n\nClient:Marie Louise La Lune", (string) $epc);
        $this->assertEquals($epc, EPC::parse((string) $epc));
        $this->assertSame('UTF-8', EPC::encoding());
        $this->assertSame(ErrorCorrection::Medium, EPC::errorCorrection());
        $this->assertNull($epc->logo());
    }

    /**
     * @see https://www.europeanpaymentscouncil.eu/document-library/guidance-documents/quick-response-code-guidelines-enable-data-capture-initiation EPC069-12 v3.0 §2.3
     */
    public function testItParsesTheVersion1ExampleAndWritesVersion2(): void
    {
        $epc = EPC::parse("BCD\n001\n1\nSCT\nBHBLDEHHXXX\nFranz Mustermänn\nDE71110220330123456789\nEUR12.3\nGDDS\nRF18539007547034");

        $this->assertEquals(new EPC('Franz Mustermänn', 'DE71110220330123456789', 'BHBLDEHHXXX', '12.3', 'GDDS', 'RF18539007547034'), $epc);
        $this->assertSame("BCD\n002\n1\nSCT\nBHBLDEHHXXX\nFranz Mustermänn\nDE71110220330123456789\nEUR12.30\nGDDS\nRF18539007547034", (string) $epc);
    }

    public function testItRejectsATrailingLineFeedAndReadsAThirdPartyTrailingSeparator(): void
    {
        $this->assertThrows(fn () => new EPC('Ada', 'FR1420041010050500013M02606', "DEUTDEFF\n", '1.00'), InvalidPayload::class, 'is not a valid 8 or 11 character BIC.');
        $this->assertThrows(fn () => new EPC('Ada', "FR1420041010050500013M02606\n"), InvalidPayload::class, 'fails its mod-97 check.');
        $this->assertEquals(new EPC('Ada', 'FR1420041010050500013M02606', amount: '12.3'), EPC::parse("BCD\n002\n1\nSCT\n\nAda\nFR1420041010050500013M02606\nEUR12.30\n"));
        $this->assertSame('12.30', EPC::payee('Ada', 'FR1420041010050500013M02606')->amount('12.3')->amount);
    }

    public function testItDoesNotReadAVersion1CodeWithoutABicOrUntranscodedText(): void
    {
        $this->assertNull(EPC::parse("BCD\n001\n1\nSCT\n\nAda\nFR1420041010050500013M02606"));
        $this->assertNull(EPC::parse("BCD\n002\n2\nSCT\n\nAdé\nFR1420041010050500013M02606"));
        $this->assertNotNull(EPC::parse("BCD\n002\n2\nSCT\n\nAda\nFR1420041010050500013M02606"));
    }

    public function testItNormalisesAFloatAmountAndValidatesInTheSetter(): void
    {
        $this->assertSame('0.30', EPC::payee('Ada', 'FR1420041010050500013M02606')->amount(0.1 + 0.2)->amount);
        $this->assertSame('1234DEHH', EPC::payee('Ada', 'FR1420041010050500013M02606')->bic('1234DEHH')->bic);

        $this->expectException(InvalidPayload::class);

        EPC::payee('Ada', 'FR1420041010050500013M02606')->amount(0);
    }

    /**
     * @param  array<string, int|float|string|null>  $arguments
     */
    #[DataProvider('invalid')]
    public function testItRejectsAnInvalidField(array $arguments, string $message): void
    {
        $fields = [...['name' => 'Ada', 'iban' => 'FR1420041010050500013M02606'], ...$arguments];
        $payload = EPC::parse("BCD\n002\n1\nSCT\n".implode("\n", [$fields['bic'] ?? '', $fields['name'], $fields['iban'], isset($fields['amount']) ? "EUR{$fields['amount']}" : '', $fields['purpose'] ?? '', $fields['reference'] ?? '', $fields['text'] ?? '', $fields['information'] ?? '']));

        $this->assertNull($payload);
        $this->expectException(InvalidPayload::class);
        $this->expectExceptionMessage($message);

        /** @phpstan-ignore argument.type */
        new EPC(...$fields);
    }

    /**
     * @return array<string, array{array<string, int|float|string|null>, string}>
     */
    public static function invalid(): array
    {
        return [
            'iban checksum' => [['iban' => 'FR1420041010050500013M02607'], 'The IBAN "FR1420041010050500013M02607" is malformed or fails its mod-97 check.'],
            'bic country' => [['bic' => 'BHBLD3HH'], 'The BIC "BHBLD3HH" is not a valid 8 or 11 character BIC.'],
            'amount 0.001' => [['amount' => '0.001'], 'The amount "0.001" is out of range or has more than 2 decimals.'],
            'amount 1000000000' => [['amount' => '1000000000'], 'The amount "1000000000" is out of range or has more than 2 decimals.'],
            'amount 1e-7' => [['amount' => 1e-7], 'The amount "0.0000001" is out of range or has more than 2 decimals.'],
            'bic unknown country' => [['bic' => 'BHBLZZHH'], 'The BIC "BHBLZZHH" is not a valid 8 or 11 character BIC.'],
            'purpose code' => [['purpose' => 'gd s'], 'The purpose code "gd s" must be 1 to 4 uppercase letters or digits.'],
            'rf checksum' => [['reference' => 'RF18539007547035'], 'The creditor reference "RF18539007547035" fails its ISO 11649 check.'],
            'name over 70' => [['name' => str_repeat('a', 71)], 'The name must be 1 to 70 characters on one line.'],
            'reference and text' => [['reference' => 'RF18539007547034', 'text' => 'x'], 'An EPC payment carries either a structured reference or unstructured text, not both.'],
            'over 331 bytes' => [['name' => str_repeat('é', 70), 'text' => str_repeat('é', 140), 'information' => str_repeat('é', 70)], 'The EPC payload must be at most 331 bytes.'],
        ];
    }
}
