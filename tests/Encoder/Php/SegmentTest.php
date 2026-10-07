<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Php;

use DefectiveCode\QrCode\Shared\Mode;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Php\Segment;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Exceptions\InvalidData;

class SegmentTest extends TestCase
{
    public function testItPacksDigitsInNumericMode(): void
    {
        $segments = Segment::for('8675309', new EncodeOptions);

        $this->assertCount(1, $segments);
        $this->assertSame('0001'.'0000000111'.'1101100011'.'1000010010'.'1001', $segments[0]->encode(1));
    }

    public function testItPacksAlphanumericPairs(): void
    {
        $segments = Segment::for('HELLO WORLD', new EncodeOptions);

        $this->assertSame('0010'.'000001011'.'01100001011'.'01111000110'.'10001011100'.'10110111000'.'10011010100'.'001101', $segments[0]->encode(1));
    }

    public function testItPacksShiftJisIntoThirteenBitKanji(): void
    {
        $segments = Segment::for('点茗', new EncodeOptions(mode: Mode::Kanji));

        $this->assertSame('1000'.'00000010'.'0110110011111'.'1101010101010', $segments[0]->encode(1));
    }

    public function testItAgreesWithTheNativeKanjiTableOnEveryBmpCharacter(): void
    {
        $expected = collect(explode("\n", rtrim((string) file_get_contents(__DIR__.'/../../Fixtures/kanji.tsv'), "\n")))
            ->skip(1)
            ->map(fn (string $line) => explode("\t", $line))
            ->mapWithKeys(fn (array $row) => [(int) hexdec($row[0]) => (int) $row[1]]);
        $actual = collect(range(0, 0xFFFF))
            ->reject(fn (int $codePoint) => $codePoint >= 0xD800 && $codePoint <= 0xDFFF)
            ->map(fn (int $codePoint) => mb_chr($codePoint, 'UTF-8'))
            ->filter(fn (string $character) => Segment::cost(Mode::Kanji, $character) !== null)
            ->map(fn (string $character) => (int) bindec(substr(Segment::for($character, new EncodeOptions(mode: Mode::Kanji))[0]->encode(1), -13)));

        $this->assertSame($expected->all(), $actual->all());
    }

    public function testItPrependsTheEciDesignator(): void
    {
        $segments = Segment::for('é', new EncodeOptions(eci: 26));

        $this->assertCount(2, $segments);
        $this->assertSame('0111'.'00011010', $segments[0]->encode(1));
        $this->assertStringStartsWith('0100', $segments[1]->encode(1));
    }

    public function testItRejectsCharactersOutsideAForcedMode(): void
    {
        $this->expectException(InvalidData::class);

        Segment::for('HELLO', new EncodeOptions(mode: Mode::Numeric));
    }
}
