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
}
