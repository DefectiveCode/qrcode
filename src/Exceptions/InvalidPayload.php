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

    public static function amount(string $amount, int $decimals = 2): self
    {
        return new self(sprintf('The amount "%s" is out of range or has more than %d decimals.', $amount, $decimals));
    }

    public static function remittance(): self
    {
        return new self('An EPC payment carries either a structured reference or unstructured text, not both.');
    }

    public static function length(): self
    {
        return new self('The EPC payload must be at most 331 bytes.');
    }

    public static function line(string $field): self
    {
        return new self(sprintf('The %s must not contain a line break.', $field));
    }

    public static function url(string $url): self
    {
        return new self(sprintf('The URL "%s" must be a valid http or https URL.', $url));
    }

    public static function secret(): self
    {
        return new self('The one-time password secret must be uppercase base32 (A-Z, 2-7).');
    }

    public static function label(): self
    {
        return new self('The one-time password issuer and account must not contain a colon.');
    }

    public static function algorithm(string $algorithm): self
    {
        return new self(sprintf('The one-time password algorithm must be SHA1, SHA256 or SHA512 (%s).', $algorithm));
    }

    public static function digits(int $digits): self
    {
        return new self(sprintf('The one-time password must have 6 or 8 digits (%d).', $digits));
    }

    public static function period(int $period): self
    {
        return new self(sprintf('The one-time password period must be at least 1 second (%d).', $period));
    }

    public static function vpa(string $address): self
    {
        return new self(sprintf('The UPI address "%s" is not a valid VPA.', $address));
    }

    public static function address(string $currency, string $address): self
    {
        return new self(sprintf('The %s address "%s" is malformed or fails its checksum.', $currency, $address));
    }

    public static function unsupported(string $field, string $scheme): self
    {
        return new self(sprintf('%s payments have no %s.', $scheme, $field));
    }

    public static function invoice(string $invoice): self
    {
        return new self(sprintf('The Lightning invoice "%s" is not a valid BOLT11 invoice.', $invoice));
    }

    public static function chain(string $chain): self
    {
        return new self(sprintf('Token transfers need an EVM chain (%s).', $chain));
    }

    public static function decimals(int $decimals): self
    {
        return new self(sprintf('The token decimals must be 0 to 77 (%d).', $decimals));
    }

    public static function emvco(): self
    {
        return new self('An EMVCo payload starts with tag 00, leaves tag 63 (the CRC) to be computed and stays within 512 characters.');
    }

    public static function tag(string $id): self
    {
        return new self(sprintf('The EMVCo tag %s needs a two-digit ID and 1 to 99 printable ASCII characters, nested only in a template.', $id));
    }

    public static function account(string $account): self
    {
        return new self(sprintf('The PromptPay account "%s" must be a 10-digit mobile number starting with 0 or a 13-digit national or tax ID.', $account));
    }

    public static function swissIban(string $iban): self
    {
        return new self(sprintf('The IBAN "%s" must be a 21-character CH or LI IBAN that passes its mod-97 check.', $iban));
    }

    public static function currency(string $currency): self
    {
        return new self(sprintf('A Swiss QR-bill is paid in CHF or EUR (%s).', $currency));
    }

    public static function reference(string $reference): self
    {
        return new self(sprintf('The reference "%s" must be a 27-digit QR reference with a QR-IBAN, and an ISO 11649 creditor reference or none with any other IBAN.', $reference));
    }

    public static function characters(string $field): self
    {
        return new self(sprintf('The %s contains characters outside the Swiss QR-bill Latin character set.', $field));
    }

    public static function country(string $country): self
    {
        return new self(sprintf('The country "%s" must be a two-letter ISO 3166-1 code.', $country));
    }
}
