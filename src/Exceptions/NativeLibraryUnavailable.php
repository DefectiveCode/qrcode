<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use RuntimeException;

class NativeLibraryUnavailable extends RuntimeException
{
    public static function at(string $path): self
    {
        return new self(sprintf('The native QR code library at [%s] cannot be loaded over FFI.', $path));
    }

    public static function version(string $path, string $found, ?string $expected): self
    {
        return new self(sprintf('The native QR code library at [%s] is version [%s], not [%s].', $path, $found, $expected));
    }
}
