<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder;

use FFI\Exception;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Encoders;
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
        putenv('QRCODE_ENCODER=php');

        $this->assertInstanceOf(PhpEncoder::class, Encoders::make());
    }

    public function testItThrowsWhenTheNativeLibraryIsMissing(): void
    {
        putenv('QRCODE_ENCODER=native');
        putenv('QRCODE_NATIVE_LIBRARY=/missing/libqrcode.so');

        $this->expectException(NativeLibraryUnavailable::class);

        Encoders::make();
    }

    public function testItFallsBackToPhpWhenTheNativeLibraryIsMissing(): void
    {
        putenv('QRCODE_ENCODER=auto');
        putenv('QRCODE_NATIVE_LIBRARY=/missing/libqrcode.so');

        $this->assertInstanceOf(PhpEncoder::class, Encoders::make());
    }

    public function testItFallsBackToPhpWhenTheNativeLibraryCannotLoad(): void
    {
        putenv('QRCODE_ENCODER=auto');
        putenv('QRCODE_NATIVE_LIBRARY='.__FILE__);

        $this->assertInstanceOf(PhpEncoder::class, Encoders::make());
    }

    #[Group('native')]
    public function testItSurfacesTheFfiExceptionWhenForced(): void
    {
        putenv('QRCODE_ENCODER=native');
        putenv('QRCODE_NATIVE_LIBRARY='.__FILE__);

        $this->expectException(Exception::class);

        Encoders::make();
    }

    #[Group('native')]
    public function testItMakesTheNativeEncoderWhenForced(): void
    {
        putenv('QRCODE_ENCODER=native');

        $this->assertInstanceOf(NativeEncoder::class, Encoders::make());
    }

    #[Group('native')]
    public function testItPrefersTheNativeEncoderWhenLoadable(): void
    {
        putenv('QRCODE_ENCODER=auto');

        $this->assertInstanceOf(NativeEncoder::class, Encoders::make());
    }
}
