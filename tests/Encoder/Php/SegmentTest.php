<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Php;

use DefectiveCode\QrCode\Shared\Mode;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Optimize;
use DefectiveCode\QrCode\Encoder\Php\Segment;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Exceptions\InvalidData;

class SegmentTest extends TestCase
{
    public function testItPacksDigitsInNumericMode(): void
    {
        $segments = Segment::for('8675309', new EncodeOptions, 1);

        $this->assertCount(1, $segments);
        $this->assertSame('0001'.'0000000111'.'1101100011'.'1000010010'.'1001', $segments[0]->encode(1));
    }

    public function testItPacksAlphanumericPairs(): void
    {
        $segments = Segment::for('HELLO WORLD', new EncodeOptions, 1);

        $this->assertSame('0010'.'000001011'.'01100001011'.'01111000110'.'10001011100'.'10110111000'.'10011010100'.'001101', $segments[0]->encode(1));
    }

    public function testItPacksShiftJisIntoThirteenBitKanji(): void
    {
        $segments = Segment::for('点茗', new EncodeOptions(mode: Mode::Kanji), 1);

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
            ->map(fn (string $character) => (int) bindec(substr(Segment::for($character, new EncodeOptions(mode: Mode::Kanji), 1)[0]->encode(1), -13)));

        $this->assertSame($expected->all(), $actual->all());
    }

    public function testItPrependsTheEciDesignator(): void
    {
        $segments = Segment::for('é', new EncodeOptions(eci: 26), 1);

        $this->assertCount(2, $segments);
        $this->assertSame('0111'.'00011010', $segments[0]->encode(1));
        $this->assertStringStartsWith('0100', $segments[1]->encode(1));
    }

    public function testItUnwindsThousandsOfRunsWithoutRecursing(): void
    {
        $this->assertCount(1000, Segment::for(str_repeat('a1234567', 500), new EncodeOptions, 1));
    }

    public function testItRejectsCharactersOutsideAForcedMode(): void
    {
        $this->expectException(InvalidData::class);

        Segment::for('HELLO', new EncodeOptions(mode: Mode::Numeric), 1);
    }

    /**
     * @param  array<string, mixed>  $options
     */
    #[DataProvider('segmentations')]
    public function testItSplitsAutoModeIntoTheCheapestSegmentsBehindItsGates(string $data, array $options, int $version, string $expected): void
    {
        /** @phpstan-ignore argument.type */
        $segments = Segment::for($data, new EncodeOptions(...$options), $version);

        $this->assertSame($expected, collect($segments)->map(fn (Segment $segment) => self::describe($segment->encode($version), $version))->implode(','));
    }

    /**
     * @return array<string, array{string, array<string, mixed>, int, string}>
     */
    public static function segmentations(): array
    {
        $speed = ['optimizeFor' => Optimize::Speed];

        return [
            'AAAAAAa' => ['AAAAAAa', [], 1, 'A6,B1'],
            'a1234567b at v1' => ['a1234567b', [], 1, 'B1,N7,B1'],
            'a1234567b at v10' => ['a1234567b', [], 10, 'B9'],
            'a12345678b at v10' => ['a12345678b', [], 10, 'B1,N8,B1'],
            'a12345678b at v27' => ['a12345678b', [], 27, 'B10'],
            'digits' => ['8675309', [], 1, 'N7'],
            'alphanumeric' => ['HELLO WORLD', [], 1, 'A11'],
            'url' => ['https://defectivecode.com', [], 1, 'B25'],
            'empty' => ['', [], 1, ''],
            'kanji and ascii' => ['点茗abc', [], 1, 'K2,B3'],
            'kanji off' => ['点茗abc', ['kanji' => false], 1, 'B9'],
            'kanji between ascii runs' => ['Tokyo Tower 東京タワー 333m', [], 1, 'B12,K5,B5'],
            'kanji beside other non-ascii' => ['東京 café', [], 1, 'B12'],
            'utf-8 strictly cheaper' => ['a点b', [], 1, 'B5'],
            'one kanji' => ['点', [], 1, 'K1'],
            'one digit' => ['1', [], 1, 'N1'],
            'kanji at the end' => ['abc点茗', [], 1, 'B3,K2'],
            'speed keeps one segment' => ['a1234567b', $speed, 1, 'B9'],
            'speed never uses kanji' => ['漢字テスト', $speed, 1, 'B15'],
            'pure kanji' => ['漢字テスト', [], 1, 'K5'],
            'eci 26 without kanji' => ['漢字テスト', ['eci' => 26], 1, 'E26,B15'],
            'pure kanji with kanji off' => ['漢字テスト', ['kanji' => false], 1, 'B15'],
            'invalid utf-8 at v1' => ["\xff1234567890", [], 1, 'B11'],
            'invalid utf-8 at v27' => ["\xff1234567890", [], 27, 'B11'],
            'other eci keeps one segment' => ['a1234567b', ['eci' => 3], 1, 'E3,B9'],
            'forced byte' => ['12345', ['mode' => Mode::Byte], 1, 'B5'],
        ];
    }

    protected static function describe(string $bits, int $version): string
    {
        $mode = match (substr($bits, 0, 4)) {
            '0001' => Mode::Numeric,
            '0010' => Mode::Alphanumeric,
            '0100' => Mode::Byte,
            '1000' => Mode::Kanji,
            default => null,
        };

        return $mode === null ? 'E'.bindec(substr($bits, 4, 8)) : $mode->name[0].bindec(substr($bits, 4, $mode->countBits($version)));
    }
}
