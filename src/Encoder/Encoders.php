<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder;

use FFI;
use DefectiveCode\QrCode\Shared\Native\Library;
use DefectiveCode\QrCode\Encoder\Php\PhpEncoder;
use DefectiveCode\QrCode\Encoder\Native\NativeEncoder;

class Encoders
{
    public static function make(): Encoder
    {
        return match (EncoderDriver::from(getenv('QRCODE_ENCODER') ?: 'auto')) {
            EncoderDriver::Php => new PhpEncoder,
            EncoderDriver::Native => new NativeEncoder(Library::open()),
            EncoderDriver::Auto => self::native(Library::load()) ?? new PhpEncoder,
        };
    }

    protected static function native(?FFI $ffi): ?NativeEncoder
    {
        return $ffi === null ? null : new NativeEncoder($ffi);
    }
}
