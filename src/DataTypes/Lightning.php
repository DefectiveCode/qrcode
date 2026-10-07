<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;
use DefectiveCode\QrCode\DataTypes\Checksums\Bech32;

/** @phpstan-consistent-constructor */
readonly class Lightning extends DataType
{
    public const int LIMIT = 4296;

    public string $invoice;

    public ?string $fallback;

    public function __construct(string $invoice, ?string $fallback = null)
    {
        $violation = static::violation($invoice, $fallback);

        if ($violation !== null) {
            throw $violation;
        }

        $this->invoice = strtolower($invoice);
        $this->fallback = $fallback === null ? null : Currency::Bitcoin->normalised($fallback);
    }

    public static function invoice(string $invoice): static
    {
        return new static($invoice);
    }

    public function fallback(string $fallback): static
    {
        return $this->with('fallback', $fallback);
    }

    public function logo(): Logo
    {
        return Brand::Lightning->logo();
    }

    public static function parse(string $payload): ?self
    {
        if (preg_match('/^(?:lightning:([0-9a-z]+)|bitcoin:([0-9a-z]+)\?lightning=([0-9a-z]+))$/iD', $payload, $matches) !== 1) {
            return null;
        }

        $arguments = $matches[1] !== '' ? [$matches[1], null] : [$matches[3], $matches[2]];

        return static::violation(...$arguments) === null ? new static(...$arguments) : null;
    }

    public function __toString(): string
    {
        return $this->fallback === null ? 'LIGHTNING:'.strtoupper($this->invoice) : "bitcoin:{$this->fallback}?lightning={$this->invoice}";
    }

    protected static function violation(string $invoice, ?string $fallback): ?InvalidPayload
    {
        $decoded = strlen($invoice) <= self::LIMIT ? Bech32::decode($invoice, limit: false) : null;

        return match (true) {
            $decoded === null, $decoded['variant'] !== 'bech32', preg_match('/^ln(bc|tb|tbs|bcrt)\d*[munp]?$/D', $decoded['hrp']) !== 1 => InvalidPayload::invoice($invoice),
            $fallback !== null && ! Currency::Bitcoin->valid($fallback) => InvalidPayload::address(Currency::Bitcoin->name, $fallback),
            default => null,
        };
    }
}
