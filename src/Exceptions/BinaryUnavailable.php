<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use RuntimeException;
use DefectiveCode\QrCode\Shared\Native\Platform;

class BinaryUnavailable extends RuntimeException
{
    public static function platform(string $name): self
    {
        return new self(sprintf('No native QR code library is built for [%s].', $name));
    }

    public static function unwritable(string $directory): self
    {
        return new self(sprintf('The native QR code library cannot be written to [%s].', $directory));
    }

    public static function download(string $url): self
    {
        return new self(sprintf('The native QR code library could not be downloaded from [%s].', $url));
    }

    public static function checksum(Platform $platform): self
    {
        return new self(sprintf('The downloaded native QR code library for [%s] does not match its pinned SHA-256.', $platform->value));
    }

    public static function unpinned(Platform $platform): self
    {
        return new self(sprintf('No SHA-256 is pinned for the native QR code library for [%s] in this release.', $platform->value));
    }
}
