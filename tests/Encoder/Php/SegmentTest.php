<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Php;

use Random\Randomizer;
use Random\Engine\Mt19937;
use DefectiveCode\QrCode\Shared\Mode;
use DefectiveCode\QrCode\Shared\Kanji;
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

    public function testItUnwindsThousandsOfRunsInOrder(): void
    {
        $segments = Segment::for(str_repeat('a1234567', 500), new EncodeOptions, 1);

        $this->assertSame(array_merge(...array_fill(0, 500, ['B1', 'N7'])), array_map(fn (Segment $segment) => self::describe($segment->encode(1), 1), $segments));
    }

    public function testItMatchesAnExactSolverOnSeededStrings(): void
    {
        $alphabet = ['0', '7', 'A', 'Z', ' ', ':', 'a', '~', 'é', 'Я', 'α', '§', '点', 'ア', 'ﾂ', '€', '😀'];
        $random = new Randomizer(new Mt19937(20261129));
        $cases = collect(range(1, 300))->map(function () use ($alphabet, $random): array {
            $palette = array_map(fn () => $alphabet[$random->getInt(0, count($alphabet) - 1)], range(1, $random->getInt(1, 4)));

            return [
                implode(array_map(fn () => $palette[$random->getInt(0, count($palette) - 1)], range(1, $random->getInt(1, 30)))),
                [1, 10, 27][$random->getInt(0, 2)],
                $random->getInt(0, 1) === 1,
            ];
        });

        $this->assertSame(
            $cases->map(fn (array $case) => [...$case, self::exact(...$case)])->all(),
            $cases->map(fn (array $case) => [...$case, collect(Segment::for($case[0], new EncodeOptions(kanji: $case[2]), $case[1]))->sum(fn (Segment $segment) => $segment->length($case[1]))])->all(),
        );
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
        $kanji = ['kanji' => true];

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
            'kanji off by default' => ['点茗abc', [], 1, 'B9'],
            'kanji and ascii' => ['点茗abc', $kanji, 1, 'K2,B3'],
            'kanji between ascii runs' => ['Tokyo Tower 東京タワー 333m', $kanji, 1, 'B12,K5,B5'],
            'kanji beside other non-ascii' => ['東京 café', $kanji, 1, 'B12'],
            'utf-8 strictly cheaper' => ['a点b', $kanji, 1, 'B5'],
            'one kanji' => ['点', $kanji, 1, 'K1'],
            'one digit' => ['1', [], 1, 'N1'],
            'kanji at the end' => ['abc点茗', $kanji, 1, 'B3,K2'],
            'speed keeps one segment' => ['a1234567b', $speed, 1, 'B9'],
            'speed never uses kanji' => ['漢字テスト', $speed + $kanji, 1, 'B15'],
            'pure kanji' => ['漢字テスト', $kanji, 1, 'K5'],
            'eci 26 without kanji' => ['漢字テスト', ['eci' => 26] + $kanji, 1, 'E26,B15'],
            'pure kanji with kanji off' => ['漢字テスト', [], 1, 'B15'],
            'invalid utf-8 at v1' => ["\xff1234567890", [], 1, 'B11'],
            'invalid utf-8 at v27' => ["\xff1234567890", [], 27, 'B11'],
            'other eci keeps one segment' => ['a1234567b', ['eci' => 3], 1, 'E3,B9'],
            'forced byte' => ['12345', ['mode' => Mode::Byte], 1, 'B5'],
        ];
    }

    protected static function exact(string $text, int $version, bool $kanji): int
    {
        $characters = mb_str_split($text, 1, 'UTF-8');
        $utf8 = self::cheapest($characters, $version, false);

        return $kanji && Kanji::eligible($text) ? min($utf8, self::cheapest($characters, $version, true)) : $utf8;
    }

    /**
     * @param  list<string>  $characters
     */
    protected static function cheapest(array $characters, int $version, bool $kanji): int
    {
        $best = [0];

        foreach (range(1, count($characters)) as $end) {
            /** @var int $cheapest */
            $cheapest = collect(range(0, $end - 1))
                ->flatMap(function (int $start) use ($characters, $end, $version, $kanji, $best): array {
                    $run = array_slice($characters, $start, $end - $start);

                    return array_map(fn (int $bits, Mode $mode) => $best[$start] + 4 + $mode->countBits($version) + $bits, self::payloads($run, $kanji), self::modes($run, $kanji));
                })
                ->min();
            $best[$end] = $cheapest;
        }

        return $best[count($characters)];
    }

    /**
     * @param  list<string>  $run
     * @return list<Mode>
     */
    protected static function modes(array $run, bool $kanji): array
    {
        $text = implode($run);

        return array_values(array_filter([
            ! $kanji || strlen($text) === count($run) ? Mode::Byte : null,
            preg_match('/\A[0-9A-Z $%*+\-.\/:]+\z/', $text) === 1 ? Mode::Alphanumeric : null,
            preg_match('/\A[0-9]+\z/', $text) === 1 ? Mode::Numeric : null,
            $kanji && Kanji::covers($text) ? Mode::Kanji : null,
        ]));
    }

    /**
     * @param  list<string>  $run
     * @return list<int>
     */
    protected static function payloads(array $run, bool $kanji): array
    {
        $count = count($run);

        return array_map(fn (Mode $mode) => match ($mode) {
            Mode::Numeric => intdiv($count, 3) * 10 + [0, 4, 7][$count % 3],
            Mode::Alphanumeric => intdiv($count, 2) * 11 + $count % 2 * 6,
            Mode::Kanji => $count * 13,
            default => strlen(implode($run)) * 8,
        }, self::modes($run, $kanji));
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
