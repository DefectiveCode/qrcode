<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder;

use FFI\Exception;
use DefectiveCode\QrCode\Config;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Encoders;
use DefectiveCode\QrCode\Encoder\EncoderDriver;
use DefectiveCode\QrCode\Encoder\Php\PhpEncoder;
use DefectiveCode\QrCode\Encoder\Native\NativeEncoder;
use DefectiveCode\QrCode\Exceptions\NativeLibraryUnavailable;

class EncodersTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv('QRCODE_ENCODER');

        parent::tearDown();
    }

    public function testItMakesThePhpEncoderWhenForced(): void
    {
        $this->configure(EncoderDriver::Php);

        $this->assertInstanceOf(PhpEncoder::class, Encoders::make());
    }

    public function testItThrowsWhenTheNativeLibraryIsMissing(): void
    {
        $this->configure(EncoderDriver::Native, '/missing/libqrcode.so');

        $this->expectException(NativeLibraryUnavailable::class);

        Encoders::make();
    }

    public function testItFallsBackToPhpWhenTheNativeLibraryIsMissing(): void
    {
        $this->configure(EncoderDriver::Auto, '/missing/libqrcode.so');

        $this->assertInstanceOf(PhpEncoder::class, Encoders::make());
    }

    public function testItFallsBackToPhpWhenTheNativeLibraryCannotLoad(): void
    {
        $this->configure(EncoderDriver::Auto, __FILE__);

        $this->assertInstanceOf(PhpEncoder::class, Encoders::make());
    }

    public function testItFollowsTheCurrentConfigOverTheEnvironment(): void
    {
        putenv('QRCODE_ENCODER=native');

        Config::use(Config::fromEnvironment()->with(encoder: EncoderDriver::Php));

        $this->assertInstanceOf(PhpEncoder::class, Encoders::make());
    }

    #[Group('native')]
    public function testItSurfacesTheFfiExceptionWhenForced(): void
    {
        $this->configure(EncoderDriver::Native, __FILE__);

        $this->expectException(Exception::class);

        Encoders::make();
    }

    #[Group('native')]
    public function testItMakesTheNativeEncoderWhenForced(): void
    {
        $this->configure(EncoderDriver::Native);

        $this->assertInstanceOf(NativeEncoder::class, Encoders::make());
    }

    #[Group('native')]
    public function testItPrefersTheNativeEncoderWhenLoadable(): void
    {
        $this->configure(EncoderDriver::Auto);

        $this->assertInstanceOf(NativeEncoder::class, Encoders::make());
    }

    protected function configure(EncoderDriver $encoder, ?string $library = null): void
    {
        Config::use(Config::current()->with(encoder: $encoder, library: $library));
    }
}
