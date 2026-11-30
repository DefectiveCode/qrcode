<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use ReflectionClass;
use InvalidArgumentException;
use DefectiveCode\QrCode\Encoder\EncodeOptions;

class InvalidOptions extends InvalidArgumentException
{
    public static function for(EncodeOptions $options): self
    {
        return new self(sprintf('The encode options are invalid (version: %s, eci: %s).', $options->version ?? 'auto', $options->eci ?? 'none'));
    }

    public static function kanjiEci(int $eci): self
    {
        return new self(sprintf('Kanji mode cannot be used with an ECI (%d), as readers would decode its bytes with the declared charset.', $eci));
    }

    public static function dataType(string $name): self
    {
        return new self(sprintf('The data type "%s" needs a lowercase alphanumeric name starting with a letter and a concrete class extending DataType.', $name));
    }

    public static function typeLogo(string $key): self
    {
        return new self(sprintf('The type logo override "%s" needs a lowercase type name that is registered (or crypto.<currency>) and a Logo, an image path or false.', $key));
    }

    public static function errorCorrection(string $errorCorrection): self
    {
        return new self(sprintf('The error correction must be L, M, Q or H (%s).', $errorCorrection));
    }

    public static function dataTypeMethod(string $name): self
    {
        return new self(sprintf('The data type "%s" has the name of a Generator method, so the Generator can never call it.', $name));
    }

    public static function shapeName(string $name): self
    {
        return new self(sprintf('The shape name "%s" must be lowercase, as Modules::named() and Eyes::named() look names up in lowercase.', $name));
    }

    /**
     * @param  class-string  $interface
     */
    public static function shape(string $kind, string $name, string $interface): self
    {
        return new self(sprintf('The %s shape "%s" must be an object or class name implementing %s.', $kind, $name, (new ReflectionClass($interface))->getShortName()));
    }
}
