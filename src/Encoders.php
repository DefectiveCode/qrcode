<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode;

use FFI;
use DefectiveCode\QrCode\Native\Library;
use DefectiveCode\QrCode\Php\PhpEncoder;
use DefectiveCode\QrCode\Native\NativeEncoder;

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
