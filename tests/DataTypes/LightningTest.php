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

    public const string TESTNET = 'lntb20m1pvjluezsp5zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zygshp58yjmdan79s6qqdhdzgynm4zwqd5d7xmw5fk98klysy043l2ahrqspp5qqqsyqcyq5rqwzqfqqqsyqcyq5rqwzqfqqqsyqcyq5rqwzqfqypqfpp3x9et2e20v6pu37c5d9vax37wxq72un989qrsgqdj545axuxtnfemtpwkc45hx9d2ft7x04mt8q7y6t0k2dge9e7h8kpy9p34ytyslj3yu569aalz2xdk8xkd7ltxqld94u8h2esmsmacgpghe9k8';

    public const string PICO = 'lnbc9678785340p1pwmna7lpp5gc3xfm08u9qy06djf8dfflhugl6p7lgza6dsjxq454gxhj9t7a0sd8dgfkx7cmtwd68yetpd5s9xar0wfjn5gpc8qhrsdfq24f5ggrxdaezqsnvda3kkum5wfjkzmfqf3jkgem9wgsyuctwdus9xgrcyqcjcgpzgfskx6eqf9hzqnteypzxz7fzypfhg6trddjhygrcyqezcgpzfysywmm5ypxxjemgw3hxjmn8yptk7untd9hxwg3q2d6xjcmtv4ezq7pqxgsxzmnyyqcjqmt0wfjjq6t5v4khxsp5zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zygsxqyjw5qcqp2rzjq0gxwkzc8w6323m55m4jyxcjwmy7stt9hwkwe2qxmy8zpsgg7jcuwz87fcqqeuqqqyqqqqlgqqqqn3qq9q9qrsgqrvgkpnmps664wgkp43l22qsgdw4ve24aca4nymnxddlnp8vh9v2sdxlu5ywdxefsfvm0fq3sesf08uf6q9a2ke0hc9j6z6wlxg5z5kqpu2v9wz';

    public const string FALLBACK = 'bc1qw508d6qejxtdg4y5r3zarvary0c5xw7kv8f3t4';

    public function testItWritesAnUppercaseInvoiceAndRoundTrips(): void
    {
        $lightning = Lightning::invoice(self::COFFEE);

        $this->assertSame('LIGHTNING:'.strtoupper(self::COFFEE), (string) $lightning);
        $this->assertEquals($lightning, Lightning::parse((string) $lightning));
        $this->assertEquals($lightning, Lightning::parse('lightning:'.self::COFFEE));
        $this->assertEquals(new Lightning(strtolower(self::UPPERCASE)), Lightning::parse('LIGHTNING:'.self::UPPERCASE));
        $this->assertSame(1, preg_match('/^[0-9A-Z $%*+\-.\/:]+$/D', (string) Lightning::invoice(self::DONATION)));
    }

    public function testItWritesTheBip321FallbackFormCarryingTheInvoiceAmount(): void
    {
        $segwit = Lightning::invoice(self::COFFEE)->fallback(strtoupper(self::FALLBACK));
        $legacy = Lightning::invoice(self::DONATION)->fallback('1RustyRX2oai4EYYDpQGWvEL62BBGqN9T');

        $this->assertSame('bitcoin:'.self::FALLBACK.'?amount=0.0025&lightning='.self::COFFEE, (string) $segwit);
        $this->assertSame('bitcoin:1RustyRX2oai4EYYDpQGWvEL62BBGqN9T?lightning='.self::DONATION, (string) $legacy);
        $this->assertEquals($segwit, Lightning::parse((string) $segwit));
        $this->assertEquals($legacy, DataTypes::detect((string) $legacy));
        $this->assertInstanceOf(Crypto::class, DataTypes::detect('bitcoin:1RustyRX2oai4EYYDpQGWvEL62BBGqN9T'));
    }

    public function testItUsesTheInvoiceAmountWhenTheBip321AmountIsOmitted(): void
    {
        $canonical = 'bitcoin:'.self::FALLBACK.'?amount=0.0025&lightning='.self::COFFEE;
        $detected = DataTypes::detect('bitcoin:'.strtoupper(self::FALLBACK).'?lightning='.strtoupper(self::COFFEE));

        $this->assertEquals(new Lightning(self::COFFEE, self::FALLBACK), $detected);
        $this->assertSame($canonical, (string) $detected);
        $this->assertSame($canonical, (string) DataTypes::detect('bitcoin:'.self::FALLBACK.'?amount=0.00250000&lightning='.self::COFFEE));
    }

    public function testItRejectsAFallbackThatWouldDescribeADifferentPayment(): void
    {
        $this->assertThrows(fn () => Lightning::invoice(self::TESTNET)->fallback(self::FALLBACK), InvalidPayload::class, 'mainnet');
        $this->assertThrows(fn () => Lightning::invoice(self::PICO)->fallback(self::FALLBACK), InvalidPayload::class, 'The amount "0.00967878534"');
        $this->assertNull(DataTypes::detect('bitcoin:'.self::FALLBACK.'?lightning='.self::TESTNET));
        $this->assertNull(DataTypes::detect('bitcoin:'.self::FALLBACK.'?lightning='.self::PICO));
        $this->assertNull(DataTypes::detect('bitcoin:'.self::FALLBACK.'?lightning='.self::COFFEE.'&label=x'));
        $this->assertNull(DataTypes::detect('bitcoin:'.self::FALLBACK.'?amount=&lightning='.self::COFFEE));
        $this->assertNull(DataTypes::detect('bitcoin:'.self::FALLBACK.'?amount=0.002500001&lightning='.self::COFFEE));
        $this->assertNull(DataTypes::detect('bitcoin:'.self::FALLBACK.'?amount=0.0025&Amount=1&lightning='.self::COFFEE));
        $this->assertNull(DataTypes::detect('bitcoin:'.self::FALLBACK.'?amount=1&lightning='.self::COFFEE));
        $this->assertNull(DataTypes::detect('bitcoin:'.self::FALLBACK.'?amount=1&lightning='.self::DONATION));
        $this->assertSame('LIGHTNING:'.strtoupper(self::PICO), (string) Lightning::invoice(self::PICO));
    }

    public function testItRejectsABadChecksumHrpStructureOrFallback(): void
    {
        $this->assertThrows(fn () => Lightning::invoice(substr(self::COFFEE, 0, -1).'q'), InvalidPayload::class, 'is not a valid BOLT11 invoice');
        $this->assertThrows(fn () => Lightning::invoice(self::COFFEE)->fallback('1RustyRX2oai4EYYDpQGWvEL62BBGqN9U'), InvalidPayload::class, 'The Bitcoin address');
        $this->assertThrows(fn () => Lightning::invoice(self::COFFEE)->fallback('1Wh4bh'), InvalidPayload::class, 'The Bitcoin address');

        collect([
            'lightning:'.substr(self::COFFEE, 0, -1).'q',
            'lightning:lnbc2500x1pvjluezpp5qqqsyqcyq5rqwzqfqqqsyqcyq5rqwzqfqqqsyqcyq5rqwzqfqypqdq5xysxxatsyp3k7enxv4jsxqzpusp5zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zygs9qrsgqrrzc4cvfue4zp3hggxp47ag7xnrlr8vgcmkjxk3j5jqethnumgkpqp23z9jclu3v0a7e0aruz366e9wqdykw6dxhdzcjjhldxq0w6wgqcnu43j',
            'lightning:lnbc2500000001p1pvjluezpp5qqqsyqcyq5rqwzqfqqqsyqcyq5rqwzqfqqqsyqcyq5rqwzqfqypqdq5xysxxatsyp3k7enxv4jsxqzpusp5zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zygs9qrsgq0lzc236j96a95uv0m3umg28gclm5lqxtqqwk32uuk4k6673k6n5kfvx3d2h8s295fad45fdhmusm8sjudfhlf6dcsxmfvkeywmjdkxcp99202x',
            'lightning:lnbc25m1pvjluezdq5vdhkven9v5sxyetpdeessp5zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zygs9q5sqqqqqqqqqqqqqqqqsgqjy08jd52dtj25pefkh0enc54lxtjtr8wnum2msrq2d8uztp9vhhpccq93ljpff0kkjgzkzcp2czlyenjphf6upazjlc8uxw7za0ynusqrfhg8u',
            'lightning:lnbc20m1pvjluezpp5qqqsyqcyq5rqwzqfqqqsyqcyq5rqwzqfqqqsyqcyq5rqwzqfqypqhp58yjmdan79s6qqdhdzgynm4zwqd5d7xmw5fk98klysy043l2ahrqs9qrsgq7ea976txfraylvgzuxs8kgcw23ezlrszfnh8r6qtfpr6cxga50aj6txm9rxrydzd06dfeawfk6swupvz4erwnyutnjq7x39ymw6j38gp49qdkj',
            'lightning:lnbc1pvjluezpp5qqqsyqcyq5rqwzqfqqqsyqcyq5rqwzqfqqqsyqcyq5rqwzqfqypqdpl2pkx2ctnv5sxxmmwwd5kgetjypeh2ursdae8g6na6hlh',
            'lightning:a12uel5l',
            'bitcoin:1RustyRX2oai4EYYDpQGWvEL62BBGqN9U?lightning='.self::DONATION,
            'bitcoin:1RustyRX2oai4EYYDpQGWvEL62BBGqN9T?label=x&lightning='.self::DONATION,
            'lightning:'.str_repeat('q', 100000),
        ])->each(fn (string $payload) => $this->assertNull(Lightning::parse($payload), $payload));
    }
}
