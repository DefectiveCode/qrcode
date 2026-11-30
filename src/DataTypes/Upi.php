<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

use DefectiveCode\QrCode\Exceptions\InvalidPayload;

/** @phpstan-consistent-constructor */
readonly class Upi extends DataType
{
    use Amounts;

    public string $address;

    public string $name;

    public ?string $amount;

    public ?string $note;

    public ?string $reference;

    public ?string $merchantCode;

    public function __construct(string $address, string $name, int|float|string|null $amount = null, ?string $note = null, ?string $reference = null, ?string $merchantCode = null)
    {
        $normalised = static::plain($amount);
        $violation = static::violation($address, $name, $normalised, $merchantCode);

        if ($violation !== null) {
            throw $violation;
        }

        $this->address = $address;
        $this->name = $name;
        $this->amount = static::cents($normalised);
        $this->note = $note;
        $this->reference = $reference;
        $this->merchantCode = $merchantCode;
    }

    public static function payee(string $address, string $name): static
    {
        return new static($address, $name);
    }

    public function amount(int|float|string $amount): static
    {
        return $this->with('amount', $amount);
    }

    public function note(string $note): static
    {
        return $this->with('note', $note);
    }

    public function reference(string $reference): static
    {
        return $this->with('reference', $reference);
    }

    public function merchantCode(string $merchantCode): static
    {
        return $this->with('merchantCode', $merchantCode);
    }

    public static function parse(string $payload): ?static
    {
        $query = preg_match('/^upi:\/\/pay\?(.*)$/isD', $payload, $matches) === 1 ? static::parameters($matches[1]) : [];

        if (! isset($query['pa'], $query['pn']) || strtoupper($query['cu'] ?? 'INR') !== 'INR' || static::violation($query['pa'], $query['pn'], $query['am'] ?? null, $query['mc'] ?? null) !== null) {
            return null;
        }

        return new static($query['pa'], $query['pn'], $query['am'] ?? null, $query['tn'] ?? null, $query['tr'] ?? null, $query['mc'] ?? null);
    }

    public function __toString(): string
    {
        return 'upi://pay?'.str_replace('%40', '@', http_build_query([
            'pa' => $this->address,
            'pn' => $this->name,
            'am' => $this->amount,
            'cu' => 'INR',
            'tn' => $this->note,
            'tr' => $this->reference,
            'mc' => $this->merchantCode,
        ], '', '&', PHP_QUERY_RFC3986));
    }

    protected static function violation(string $address, string $name, ?string $amount, ?string $merchantCode): ?InvalidPayload
    {
        return match (true) {
            preg_match('/^[A-Za-z0-9.\-_]{2,256}@[A-Za-z]{2,64}$/D', $address) !== 1 => InvalidPayload::vpa($address),
            $name === '' => InvalidPayload::payee(),
            $amount !== null && (preg_match('/^\d{1,9}(\.\d{1,2})?$/D', $amount) !== 1 || (float) $amount <= 0) => InvalidPayload::amount($amount),
            $merchantCode !== null && preg_match('/^\d{4}$/D', $merchantCode) !== 1 => InvalidPayload::merchantCode($merchantCode),
            default => null,
        };
    }
}
