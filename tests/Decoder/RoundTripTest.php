<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Decoder;

use DefectiveCode\QrCode\Shared\Mask;
use DefectiveCode\QrCode\Shared\Mode;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Encoders;
use DefectiveCode\QrCode\Encoder\Render\Style;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Decoder\DecoderDriver;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Tests\Fixtures\Corpus;
use DefectiveCode\QrCode\Shared\ErrorCorrection;

class RoundTripTest extends TestCase
{
    #[Group('native')]
    #[DataProvider('symbols')]
    public function testTheNativeReaderReadsBackWhatTheEncoderWrote(string $text, Mode $mode, ?int $eci, ErrorCorrection $errorCorrection, int $version, Mask $mask): void
    {
        $this->assertReadsBack(DecoderDriver::Native, $text, $mode, $eci, $errorCorrection, $version, $mask);
    }

    #[DataProvider('symbols')]
    public function testThePhpReaderReadsBackWhatTheEncoderWrote(string $text, Mode $mode, ?int $eci, ErrorCorrection $errorCorrection, int $version, Mask $mask): void
    {
        $this->assertReadsBack(DecoderDriver::Php, $text, $mode, $eci, $errorCorrection, $version, $mask);
    }

    /**
     * @return array<string, array{string, Mode, ?int, ErrorCorrection, int, Mask}>
     */
    public static function symbols(): array
    {
        /** @var array<string, array{string, Mode, ?int}> $payloads */
        $payloads = [
            'numeric' => ['31415926535', Mode::Numeric, null],
            'alphanumeric' => ['HELLO QR', Mode::Alphanumeric, null],
            'UTF-8 bytes' => ['héllo', Mode::Byte, null],
            'bytes with ECI 26' => ['naïve', Mode::Byte, 26],
            'kanji' => ['漢字', Mode::Kanji, null],
        ];

        /** @var array<string, array{string, Mode, ?int, ErrorCorrection, int, Mask}> */
        return collect($payloads)
            ->flatMap(fn (array $payload, string $name) => collect(ErrorCorrection::cases())
                ->flatMap(fn (ErrorCorrection $errorCorrection) => collect([1, 7, 20, 40])
                    ->mapWithKeys(fn (int $version) => ["{$name}, {$errorCorrection->name}, v{$version}" => [...$payload, $errorCorrection, $version, Mask::from(($errorCorrection->value + $version) % 8)]])))
            ->all();
    }

    protected function assertReadsBack(DecoderDriver $driver, string $text, Mode $mode, ?int $eci, ErrorCorrection $errorCorrection, int $version, Mask $mask): void
    {
        $matrix = Encoders::make()->encode($text, new EncodeOptions($errorCorrection, $mode, $version, $mask, $eci, boostErrorCorrection: false));
        $code = Corpus::decoder($driver)->read(Corpus::render($matrix, new Style(($matrix->size + 8) * 4, ignoreScanLimits: true)));

        $this->assertSame([$text, $matrix->version, $matrix->errorCorrection, $matrix->mask, $eci !== null], [$code->text, $code->version, $code->errorCorrection, $code->mask, $code->hasEci]);
    }
}
