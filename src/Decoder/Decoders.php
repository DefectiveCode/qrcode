<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder;

use FFI;
use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\Shared\Native\Library;
use DefectiveCode\QrCode\Decoder\Php\PhpDecoder;
use DefectiveCode\QrCode\Decoder\Native\NativeDecoder;
use DefectiveCode\QrCode\Exceptions\NativeLibraryUnavailable;

class Decoders
{
    public static function make(): Decoder
    {
        return match (Config::current()->decoder) {
            DecoderDriver::Php => new PhpDecoder,
            DecoderDriver::Native => new NativeDecoder(Library::load() ?? throw NativeLibraryUnavailable::at(Library::path())),
            DecoderDriver::Auto => self::native(Library::load()) ?? new PhpDecoder,
        };
    }

    protected static function native(?FFI $ffi): ?NativeDecoder
    {
        return $ffi === null ? null : new NativeDecoder($ffi);
    }
}
