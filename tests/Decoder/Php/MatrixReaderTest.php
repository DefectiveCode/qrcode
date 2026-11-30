<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Decoder\Php;

use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Shared\Mask;
use DefectiveCode\QrCode\Shared\Mode;
use DefectiveCode\QrCode\Decoder\Point;
use DefectiveCode\QrCode\Shared\Matrix;
use DefectiveCode\QrCode\Shared\Symbol;
use DefectiveCode\QrCode\Shared\Version;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Decoder\Corners;
use DefectiveCode\QrCode\Decoder\Php\Grid;
use DefectiveCode\QrCode\Shared\Codewords;
use DefectiveCode\QrCode\Shared\FunctionMap;
use DefectiveCode\QrCode\Shared\ReedSolomon;
use DefectiveCode\QrCode\Decoder\ContentType;
use DefectiveCode\QrCode\Decoder\DecodedCode;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Decoder\Php\Bitstream;
use DefectiveCode\QrCode\Decoder\Php\Detection;
use DefectiveCode\QrCode\Encoder\Php\Placement;
use DefectiveCode\QrCode\Encoder\Php\Codestream;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Decoder\Php\MatrixReader;
use DefectiveCode\QrCode\Decoder\StructuredAppend;
use DefectiveCode\QrCode\Tests\Fixtures\EncoderFixture;

class MatrixReaderTest extends TestCase
{
    protected const string ALPHANUMERIC = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ $%*+-./:';

    #[DataProvider('symbols')]
    public function testItReadsTheTextBytesAndContentTypeTheNativeReaderReports(int $row, string $text, string $bytes, ContentType $contentType, bool $hasEci): void
    {
        $fixture = self::fixture($row);
        $code = self::read($fixture->matrix ?? self::fail("Row {$row} has no matrix."));

        $this->assertSame([bin2hex($text), bin2hex($bytes), $contentType, $hasEci], [bin2hex($code->text), bin2hex($code->bytes), $code->contentType, $code->hasEci]);
        $this->assertSame([$fixture->matrix->version, $fixture->matrix->errorCorrection, $fixture->matrix->mask], [$code->version, $code->errorCorrection, $code->mask]);
    }

    /**
     * @return array<string, array{int, string, string, ContentType, bool}>
     */
    public static function symbols(): array
    {
        $plain = fn (int $row) => [$row, self::fixture($row)->data, self::fixture($row)->data, ContentType::Text, false];
        $latin = fn (int $row) => (string) mb_convert_encoding(self::fixture($row)->data, 'UTF-8', 'ISO-8859-1');

        return [
            'numeric v1' => $plain(1),
            'alphanumeric v6' => $plain(39),
            'mixed segments v10' => $plain(422),
            'alphanumeric v27' => $plain(44),
            'numeric v40' => $plain(9),
            'ECI 3' => [233, $latin(233), self::fixture(233)->data, ContentType::Text, true],
            'ECI 26' => [209, self::fixture(209)->data, self::fixture(209)->data, ContentType::Text, true],
            'ECI 899' => [217, $latin(217), self::fixture(217)->data, ContentType::Binary, true],
            'ECI 16384' => [241, '', self::fixture(241)->data, ContentType::UnknownEci, true],
            'ECI 999999' => [218, '', self::fixture(218)->data, ContentType::UnknownEci, true],
            'kanji' => [118, self::fixture(118)->data, (string) mb_convert_encoding(self::fixture(118)->data, 'SJIS', 'UTF-8'), ContentType::Text, false],
            'kanji 0x817C as U+2212' => [275, "\u{2212}", "\x81\x7C", ContentType::Text, false],
            'kanji then bytes' => [335, self::fixture(335)->data, "\x93\x5F\xE4\xAAabc", ContentType::Text, false],
            'binary bytes as Latin-1' => [149, $latin(149), self::fixture(149)->data, ContentType::Binary, false],
            'Shift_JIS guessed' => [73, "Defective Code \u{7B28}", self::fixture(73)->data, ContentType::Text, false],
        ];
    }

    #[DataProvider('encoded')]
    public function testItReadsEveryEncoderFixture(EncoderFixture $fixture): void
    {
        $matrix = $fixture->matrix ?? self::fail("{$fixture->name} has no matrix.");
        $code = self::read($matrix);
        $kanji = $fixture->options['mode'] === Mode::Kanji || ($fixture->options['mode'] === Mode::Auto && $fixture->options['kanji'] && $fixture->options['eci'] === null && preg_match('/[^\x00-\x7F]/', $fixture->data) === 1);
        $text = match (true) {
            $fixture->options['eci'] > 899 => '',
            in_array($fixture->options['eci'], [3, 899], true) => (string) mb_convert_encoding($fixture->data, 'UTF-8', 'ISO-8859-1'),
            default => $fixture->data,
        };

        $this->assertSame([$matrix->version, $matrix->errorCorrection, $matrix->mask], [$code->version, $code->errorCorrection, $code->mask]);
        $this->assertContains(bin2hex($code->bytes), array_map(bin2hex(...), $kanji ? [$fixture->data, (string) mb_convert_encoding($fixture->data, 'SJIS', 'UTF-8')] : [$fixture->data]));
        $this->assertTrue(! mb_check_encoding($fixture->data, 'UTF-8') || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $fixture->data) === 1 || $code->text === $text);
    }

    /**
     * @return array<string, array{EncoderFixture}>
     */
    public static function encoded(): array
    {
        return EncoderFixture::encoded();
    }

    #[DataProvider('streams')]
    public function testItReadsHandBuiltStreams(string $bits, string $text, ContentType $contentType, ?StructuredAppend $sequence): void
    {
        $code = self::read(self::placed($bits, 2, ErrorCorrection::Medium));

        $this->assertSame([bin2hex($text), $contentType], [bin2hex($code->text), $code->contentType]);
        $this->assertEquals($sequence, $code->sequence);
    }

    /**
     * @return array<string, array{string, string, ContentType, ?StructuredAppend}>
     */
    public static function streams(): array
    {
        return [
            'FNC1 first position' => ['0101'.'0010'.'000000111'.self::alphanumeric('01%%2%3'), "01%2\x1D3", ContentType::Gs1, null],
            'FNC1 second position' => ['1001'.'01100001'.'0010'.'000000010'.self::alphanumeric('A%'), "97A\x1D", ContentType::Mixed, null],
            'FNC1 second position with a letter' => ['1001'.'10100101'.self::bytes('AB'), 'AAB', ContentType::Text, null],
            'structured append' => ['0011'.'0010'.'0011'.'10101010'.'0100'.'00000010'.'0100000101000010', 'AB', ContentType::Text, new StructuredAppend(2, 4, 0xAA)],
            'Latin-1 bytes without an ECI' => ['0100'.'00000011'.'110010010110111011101000', 'Énè', ContentType::Text, null],
            'ISO 15434' => ['0100'.'00000111'.implode(array_map(fn (string $byte) => sprintf('%08b', ord($byte)), str_split("[)>\x1E06X"))), "[)>\x1E06X", ContentType::Iso15434, null],
            'numeric then a control byte' => ['0001'.'0000000010'.'0001100'.self::bytes("\x01"), "12\x01", ContentType::Mixed, null],
            'ECI 0 as CP437' => [self::eci(0, "\x80\x81"), "\u{C7}\u{FC}", ContentType::Text, null],
            'ECI 13 as ISO-8859-11' => [self::eci(13, "\xA1"), "\u{E01}", ContentType::Text, null],
            'ECI 21 as CP1250' => [self::eci(21, "\x8A"), "\u{160}", ContentType::Text, null],
            'ECI 24 as CP1256' => [self::eci(24, "\xC7"), "\u{627}", ContentType::Text, null],
            'ECI 25 as UTF-16BE' => [self::eci(25, "\x00\x01\x00\x41"), "\x01A", ContentType::Text, null],
            'ECI 25 leaves numeric data alone' => ['0111'.'00011001'.'0001'.'0000000010'.'0001100', '12', ContentType::Text, null],
            'ECI 25 leaves alphanumeric data alone' => ['0111'.'00011001'.'0010'.'000000010'.self::alphanumeric('AB'), 'AB', ContentType::Text, null],
            'ECI 27 as ASCII' => [self::eci(27, "A\xE9"), "A\u{FFFD}", ContentType::Text, null],
            'an unmapped ECI' => [self::eci(14, 'AB'), '', ContentType::UnknownEci, null],
            'repeated FNC1 first position' => ['0101'.'0101'.self::bytes('AB'), 'AB', ContentType::Gs1, null],
            'ECI 31 as GBK' => [self::eci(31, "\xB0\xA1"), "\u{554A}", ContentType::Text, null],
            'ECI 33 as UTF-16LE' => [self::eci(33, "\x41\x00\x42\x00"), 'AB', ContentType::Text, null],
            'ECI 34 as UTF-32BE' => [self::eci(34, "\x00\x00\x00\x41"), 'A', ContentType::Text, null],
            'ECI 35 as UTF-32LE' => [self::eci(35, "\x41\x00\x00\x00"), 'A', ContentType::Text, null],
            'mixed binary and text' => ['0111'.'00011010'.'0100'.'00000010'.'0100000101000010'.'0111'.'00000011'.'0100'.'00000010'.'0000000100000010', "AB\x01\x02", ContentType::Mixed, null],
        ];
    }

    #[DataProvider('malformed')]
    public function testItRefusesAMalformedStream(string $bits): void
    {
        $codewords = array_map(fn (string $byte) => (int) bindec(str_pad($byte, 8, '0')), str_split($bits, 8));

        $this->assertNull(Bitstream::pieces($codewords, 2));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function malformed(): array
    {
        return [
            'FNC1 second position after data' => [self::bytes('AB').'1001'.'01100001'],
            'FNC1 second position twice' => ['1001'.'01100001'.'1001'.'01100001'],
            'structured append index past its size' => ['0011'.'0100'.'0011'.'10101010'],
            'ECI designator past 999999' => ['0111'.'110'.sprintf('%021b', 1_000_000)],
            'Kanji value with a 0x7F trail byte' => ['1000'.'00000001'.sprintf('%013b', 0x3F)],
            'Kanji value with a 0xFD trail byte' => ['1000'.'00000001'.sprintf('%013b', 0xBD)],
        ];
    }

    public function testItParsesASymbolFullOfControlHeadersWithinASmallBudget(): void
    {
        $codewords = array_fill(0, Version::dataCodewords(40, ErrorCorrection::Low), 0x55);
        memory_reset_peak_usage();
        $before = memory_get_usage();

        $this->assertCount(5912, Bitstream::pieces($codewords, 40) ?? []);
        $this->assertLessThan(4 * 1024 * 1024, memory_get_peak_usage() - $before);
    }

    public function testItFlagsAnEciDesignatorThatNoDataFollows(): void
    {
        $code = self::read(self::placed(self::bytes('AB').'0111'.'00011010', 2, ErrorCorrection::Medium));

        $this->assertSame(['AB', true], [$code->text, $code->hasEci]);
    }

    public function testItCorrectsAsManyDamagedCodewordsAsEachBlockAllows(): void
    {
        $fixture = self::fixture(422);
        $matrix = $fixture->matrix ?? self::fail('Row 422 has no matrix.');
        $order = Symbol::order(FunctionMap::for($matrix->version));
        $correctable = Codewords::correctable($matrix->version, $matrix->errorCorrection);
        $damaged = collect(range(0, Codewords::total($matrix->version) - 1))
            ->groupBy(fn (int $codeword) => Codewords::block($codeword, $matrix->version, $matrix->errorCorrection))
            ->flatMap(fn (Collection $codewords) => $codewords->take($correctable))
            ->flatMap(fn (int $codeword) => array_slice($order, $codeword * 8, 8))
            ->reduce(fn (string $modules, int $index) => substr_replace($modules, $modules[$index] === "\x01" ? "\x00" : "\x01", $index, 1), self::grid($matrix)->modules);

        $this->assertSame($fixture->data, self::read(new Grid($matrix->size, $damaged))->text);
    }

    protected static function fixture(int $row): EncoderFixture
    {
        return (collect(EncoderFixture::encoded())->first(fn (array $case, string $name) => str_ends_with($name, " #{$row}")) ?? self::fail("Row {$row} is missing."))[0];
    }

    protected static function read(Matrix|Grid $symbol): DecodedCode
    {
        $grid = $symbol instanceof Grid ? $symbol : self::grid($symbol);

        return MatrixReader::read(new Detection($grid, new Corners(new Point(0, 0), new Point($grid->size, 0), new Point($grid->size, $grid->size), new Point(0, $grid->size))), false) ?? self::fail('The symbol did not decode.');
    }

    protected static function grid(Matrix $matrix): Grid
    {
        return new Grid($matrix->size, implode(array_map(fn (int $index) => $matrix->isDark($index % $matrix->size, intdiv($index, $matrix->size)) ? "\x01" : "\x00", range(0, $matrix->size ** 2 - 1))));
    }

    /**
     * @param  int<1, 40>  $version
     */
    protected static function placed(string $bits, int $version, ErrorCorrection $errorCorrection): Grid
    {
        $capacity = Version::dataCodewords($version, $errorCorrection) * 8;
        $aligned = str_pad($bits.'0000', intdiv(strlen($bits) + 11, 8) * 8, '0');
        $data = array_map(bindec(...), str_split(str_pad($aligned, $capacity, '1110110000010001'), 8));
        $codestream = new class extends Codestream
        {
            /**
             * @param  list<int>  $data
             * @return list<int>
             */
            public static function codewords(array $data, int $version, ErrorCorrection $errorCorrection): array
            {
                $blocks = self::blocks($data, $version, $errorCorrection);
                $divisor = ReedSolomon::divisor(Version::eccCodewordsPerBlock($version, $errorCorrection));

                return [...self::interleave($blocks), ...self::interleave($blocks->map(fn (array $block) => ReedSolomon::remainder($block, $divisor)))];
            }
        };
        $placed = Placement::place($codestream::codewords(array_map(intval(...), $data), $version, $errorCorrection), $version);

        return new Grid($version * 4 + 17, Placement::draw($placed, $version, $errorCorrection, Mask::Two));
    }

    protected static function bytes(string $bytes): string
    {
        return '0100'.sprintf('%08b', strlen($bytes)).implode(array_map(fn (string $byte) => sprintf('%08b', ord($byte)), str_split($bytes)));
    }

    protected static function eci(int $eci, string $bytes): string
    {
        return '0111'.sprintf('%08b', $eci).self::bytes($bytes);
    }

    protected static function alphanumeric(string $text): string
    {
        return implode(array_map(fn (string $pair) => strlen($pair) === 2
            ? sprintf('%011b', strpos(self::ALPHANUMERIC, $pair[0]) * 45 + strpos(self::ALPHANUMERIC, $pair[1]))
            : sprintf('%06b', strpos(self::ALPHANUMERIC, $pair)), str_split($text, 2)));
    }
}
