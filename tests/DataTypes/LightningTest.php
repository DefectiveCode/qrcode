<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes;

use DefectiveCode\QrCode\DataTypes;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\DataTypes\Crypto;
use DefectiveCode\QrCode\DataTypes\Lightning;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;

/**
 * @see https://github.com/lightning/bolts/blob/master/11-payment-encoding.md#examples
 */
class LightningTest extends TestCase
{
    public const string DONATION = 'lnbc1pvjluezsp5zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zygspp5qqqsyqcyq5rqwzqfqqqsyqcyq5rqwzqfqqqsyqcyq5rqwzqfqypqdpl2pkx2ctnv5sxxmmwwd5kgetjypeh2ursdae8g6twvus8g6rfwvs8qun0dfjkxaq9qrsgq357wnc5r2ueh7ck6q93dj32dlqnls087fxdwk8qakdyafkq3yap9us6v52vjjsrvywa6rt52cm9r9zqt8r2t7mlcwspyetp5h2tztugp9lfyql';

    public const string COFFEE = 'lnbc2500u1pvjluezsp5zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zygspp5qqqsyqcyq5rqwzqfqqqsyqcyq5rqwzqfqqqsyqcyq5rqwzqfqypqdq5xysxxatsyp3k7enxv4jsxqzpu9qrsgquk0rl77nj30yxdy8j9vdx85fkpmdla2087ne0xh8nhedh8w27kyke0lp53ut353s06fv3qfegext0eh0ymjpf39tuven09sam30g4vgpfna3rh';

    public const string UPPERCASE = 'LNBC25M1PVJLUEZPP5QQQSYQCYQ5RQWZQFQQQSYQCYQ5RQWZQFQQQSYQCYQ5RQWZQFQYPQDQ5VDHKVEN9V5SXYETPDEESSP5ZYG3ZYG3ZYG3ZYG3ZYG3ZYG3ZYG3ZYG3ZYG3ZYG3ZYG3ZYG3ZYGS9Q5SQQQQQQQQQQQQQQQQSGQ2A25DXL5HRNTDTN6ZVYDT7D66HYZSYHQS4WDYNAVYS42XGL6SGX9C4G7ME86A27T07MDTFRY458RTJR0V92CNMSWPSJSCGT2VCSE3SGPZ3UAPA';

    public function testItWritesAnUppercaseInvoiceAndRoundTrips(): void
    {
        $lightning = Lightning::invoice(self::COFFEE);

        $this->assertSame('LIGHTNING:'.strtoupper(self::COFFEE), (string) $lightning);
        $this->assertEquals($lightning, Lightning::parse((string) $lightning));
        $this->assertEquals($lightning, Lightning::parse('lightning:'.self::COFFEE));
        $this->assertEquals(new Lightning(strtolower(self::UPPERCASE)), Lightning::parse('LIGHTNING:'.self::UPPERCASE));
        $this->assertSame(1, preg_match('/^[0-9A-Z $%*+\-.\/:]+$/D', (string) Lightning::invoice(self::DONATION)));
    }

    public function testItWritesTheBip321FallbackFormInLowercase(): void
    {
        $segwit = Lightning::invoice(self::COFFEE)->fallback('BC1QW508D6QEJXTDG4Y5R3ZARVARY0C5XW7KV8F3T4');
        $legacy = Lightning::invoice(self::DONATION)->fallback('1RustyRX2oai4EYYDpQGWvEL62BBGqN9T');

        $this->assertSame('bitcoin:bc1qw508d6qejxtdg4y5r3zarvary0c5xw7kv8f3t4?lightning='.self::COFFEE, (string) $segwit);
        $this->assertSame('bitcoin:1RustyRX2oai4EYYDpQGWvEL62BBGqN9T?lightning='.self::DONATION, (string) $legacy);
        $this->assertEquals($segwit, Lightning::parse((string) $segwit));
        $this->assertEquals($legacy, DataTypes::detect((string) $legacy));
        $this->assertInstanceOf(Crypto::class, DataTypes::detect('bitcoin:1RustyRX2oai4EYYDpQGWvEL62BBGqN9T'));
    }

    public function testItRejectsABadChecksumHrpOrFallback(): void
    {
        $this->assertThrows(fn () => Lightning::invoice(substr(self::COFFEE, 0, -1).'q'), InvalidPayload::class, 'is not a valid BOLT11 invoice');
        $this->assertThrows(fn () => Lightning::invoice(self::COFFEE)->fallback('1RustyRX2oai4EYYDpQGWvEL62BBGqN9U'), InvalidPayload::class, 'The Bitcoin address');
        $this->assertThrows(fn () => Lightning::invoice(self::COFFEE)->fallback('1Wh4bh'), InvalidPayload::class, 'The Bitcoin address');

        collect([
            'lightning:'.substr(self::COFFEE, 0, -1).'q',
            'lightning:lnbc2500x1pvjluezpp5qqqsyqcyq5rqwzqfqqqsyqcyq5rqwzqfqqqsyqcyq5rqwzqfqypqdq5xysxxatsyp3k7enxv4jsxqzpusp5zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zygs9qrsgqrrzc4cvfue4zp3hggxp47ag7xnrlr8vgcmkjxk3j5jqethnumgkpqp23z9jclu3v0a7e0aruz366e9wqdykw6dxhdzcjjhldxq0w6wgqcnu43j',
            'lightning:LNBC2500u1pvjluezpp5qqqsyqcyq5rqwzqfqqqsyqcyq5rqwzqfqqqsyqcyq5rqwzqfqypqdpquwpc4curk03c9wlrswe78q4eyqc7d8d0xqzpuyk0sg5g70me25alkluzd2x62aysf2pyy8edtjeevuv4p2d5p76r4zkmneet7uvyakky2zr4cusd45tftc9c5fh0nnqpnl2jfll544esqchsrny',
            'lightning:a12uel5l',
            'bitcoin:1RustyRX2oai4EYYDpQGWvEL62BBGqN9U?lightning='.self::COFFEE,
            'bitcoin:1RustyRX2oai4EYYDpQGWvEL62BBGqN9T?amount=1&lightning='.self::COFFEE,
            'lightning:'.str_repeat('q', 100000),
        ])->each(fn (string $payload) => $this->assertNull(Lightning::parse($payload), $payload));
    }
}
