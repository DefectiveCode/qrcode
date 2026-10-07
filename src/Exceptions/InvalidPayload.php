<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use InvalidArgumentException;

class InvalidPayload extends InvalidArgumentException
{
    public static function email(string $address): self
    {
        return new self(sprintf('The email address "%s" is invalid.', $address));
    }

    public static function field(string $field, int $limit): self
    {
        return new self(sprintf('The %s must be 1 to %d characters on one line.', $field, $limit));
    }

    public static function transitionDisable(int $bitmap): self
    {
        return new self(sprintf('The Wi-Fi transition-disable bitmap must be 0 to 15 (%d).', $bitmap));
    }

    public static function identity(): self
    {
        return new self('A Wi-Fi EAP method needs an identity.');
    }

    public static function iban(string $iban): self
    {
        return new self(sprintf('The IBAN "%s" is malformed or fails its mod-97 check.', $iban));
    }

    public static function bic(string $bic): self
    {
        return new self(sprintf('The BIC "%s" is not a valid 8 or 11 character BIC.', $bic));
    }

    public static function amount(string $amount): self
    {
        return new self(sprintf('The amount "%s" is out of range or has more than 2 decimals.', $amount));
    }

    public static function remittance(): self
    {
        return new self('An EPC payment carries either a structured reference or unstructured text, not both.');
    }

    public static function length(): self
    {
        return new self('The EPC payload must be at most 331 bytes.');
    }
}
