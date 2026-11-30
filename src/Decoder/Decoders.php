<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder;

use DefectiveCode\QrCode\Shared\Native\Library;
use DefectiveCode\QrCode\Decoder\Native\NativeDecoder;
use DefectiveCode\QrCode\Exceptions\NativeLibraryUnavailable;

class Decoders
{
    public static function make(): Decoder
    {
        return new NativeDecoder(Library::load() ?? throw NativeLibraryUnavailable::at(Library::path()));
    }
}
