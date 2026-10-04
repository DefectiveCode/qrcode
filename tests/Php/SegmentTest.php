<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Php;

use DefectiveCode\QrCode\Mode;
use DefectiveCode\QrCode\Php\Segment;
use DefectiveCode\QrCode\EncodeOptions;
use DefectiveCode\QrCode\Tests\TestCase;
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

        $this->assertSame(2, $segments[0]->characters);
        $this->assertSame('0110110011111'.'1101010101010', $segments[0]->bits);
    }

    public function testItPrependsTheEciDesignator(): void
    {
        $segments = Segment::for('é', new EncodeOptions(eci: 26));

        $this->assertCount(2, $segments);
        $this->assertSame('0111'.'00011010', $segments[0]->encode(1));
        $this->assertSame(0x4, $segments[1]->indicator);
    }

    public function testItRejectsCharactersOutsideAForcedMode(): void
    {
        $this->expectException(InvalidData::class);

        Segment::for('HELLO', new EncodeOptions(mode: Mode::Numeric));
    }
}
