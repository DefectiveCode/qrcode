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
        putenv('QRCODE_NATIVE_LIBRARY');

        parent::tearDown();
    }

    public function testItMakesThePhpEncoderWhenForced(): void
    {
        $this->environment('QRCODE_ENCODER=php');

        $this->assertInstanceOf(PhpEncoder::class, Encoders::make());
    }

    public function testItThrowsWhenTheNativeLibraryIsMissing(): void
    {
        $this->environment('QRCODE_ENCODER=native', 'QRCODE_NATIVE_LIBRARY=/missing/libqrcode.so');

        $this->expectException(NativeLibraryUnavailable::class);

        Encoders::make();
    }

    public function testItFallsBackToPhpWhenTheNativeLibraryIsMissing(): void
    {
        $this->environment('QRCODE_ENCODER=auto', 'QRCODE_NATIVE_LIBRARY=/missing/libqrcode.so');

        $this->assertInstanceOf(PhpEncoder::class, Encoders::make());
    }

    public function testItFallsBackToPhpWhenTheNativeLibraryCannotLoad(): void
    {
        $this->environment('QRCODE_ENCODER=auto', 'QRCODE_NATIVE_LIBRARY='.__FILE__);

        $this->assertInstanceOf(PhpEncoder::class, Encoders::make());
    }

    public function testItFollowsTheCurrentConfigOverTheEnvironment(): void
    {
        $this->environment('QRCODE_ENCODER=native', 'QRCODE_NATIVE_LIBRARY=/missing/libqrcode.so');

        Config::use(Config::current()->with(encoder: EncoderDriver::Php));

        $this->assertInstanceOf(PhpEncoder::class, Encoders::make());
    }

    #[Group('native')]
    public function testItSurfacesTheFfiExceptionWhenForced(): void
    {
        $this->environment('QRCODE_ENCODER=native', 'QRCODE_NATIVE_LIBRARY='.__FILE__);

        $this->expectException(Exception::class);

        Encoders::make();
    }

    #[Group('native')]
    public function testItMakesTheNativeEncoderWhenForced(): void
    {
        $this->environment('QRCODE_ENCODER=native');

        $this->assertInstanceOf(NativeEncoder::class, Encoders::make());
    }

    #[Group('native')]
    public function testItPrefersTheNativeEncoderWhenLoadable(): void
    {
        $this->environment('QRCODE_ENCODER=auto');

        $this->assertInstanceOf(NativeEncoder::class, Encoders::make());
    }

    protected function environment(string ...$settings): void
    {
        array_map(putenv(...), $settings);

        Config::use(Config::fromEnvironment());
    }
}
