<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Decoder;

use DefectiveCode\QrCode\Config;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Decoder\Decoders;
use DefectiveCode\QrCode\Encoder\Encoders;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Decoder\DecoderDriver;
use DefectiveCode\QrCode\Decoder\Php\PhpDecoder;
use DefectiveCode\QrCode\Encoder\Php\PhpEncoder;
use DefectiveCode\QrCode\Decoder\Native\NativeDecoder;
use DefectiveCode\QrCode\Exceptions\NativeLibraryUnavailable;

class DecodersTest extends TestCase
{
    #[DataProvider('unavailable')]
    public function testItThrowsWhenTheNativeDecoderIsForcedAndTheLibraryCannotBeUsed(string $library): void
    {
        Config::use(Config::current()->with(decoder: DecoderDriver::Native, library: $library, download: false));

        $this->expectException(NativeLibraryUnavailable::class);
        $this->expectExceptionMessage("The native QR code library at [{$library}] cannot be loaded over FFI.");

        Decoders::make();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unavailable(): array
    {
        return [
            'missing' => ['/missing/libqrcode.so'],
            'not a library' => [__FILE__],
        ];
    }

    #[DataProvider('unavailable')]
    public function testItFallsBackToThePhpReaderWhenTheLibraryCannotBeUsed(string $library): void
    {
        Config::use(Config::current()->with(library: $library, download: false));

        $this->assertInstanceOf(PhpDecoder::class, Decoders::make());
    }

    public function testItMakesThePhpReaderWhenForced(): void
    {
        Config::use(Config::current()->with(decoder: DecoderDriver::Php));

        $this->assertInstanceOf(PhpDecoder::class, Decoders::make());
    }

    public function testItLeavesTheEncoderOnItsPhpFallbackWhenTheLibraryCannotLoad(): void
    {
        Config::use(Config::current()->with(library: __FILE__, download: false));

        $this->assertInstanceOf(PhpEncoder::class, Encoders::make());
    }

    #[Group('native')]
    public function testItMakesTheNativeDecoderWhenTheLibraryLoads(): void
    {
        $this->assertInstanceOf(NativeDecoder::class, Decoders::make());
    }
}
