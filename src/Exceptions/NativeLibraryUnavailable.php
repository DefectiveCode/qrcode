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
}
