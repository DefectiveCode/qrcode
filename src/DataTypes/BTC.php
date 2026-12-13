<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

use Illuminate\Support\Arr;
use DefectiveCode\QrCode\Encoder\Render\Logo;

/** @phpstan-consistent-constructor */
readonly class BTC extends DataType
{
    use Amounts;

    public string $address;

    public ?string $amount;

    public ?string $label;

    public ?string $message;

    public ?string $returnAddress;

    /**
     * @param  array{label?: int|float|string|null, message?: int|float|string|null, returnAddress?: ?string}  $options
     */
    public function __construct(int|string $address, int|float|string|null $amount = null, array $options = [])
    {
        $this->address = (string) $address;
        $this->amount = static::plain($amount);
        $this->label = static::string($options['label'] ?? null);
        $this->message = static::string($options['message'] ?? null);
        $this->returnAddress = $options['returnAddress'] ?? null;
    }

    public static function address(int|string $address): static
    {
        return new static($address);
    }

    public function amount(int|float|string $amount): static
    {
        return $this->with('amount', $amount);
    }

    public function label(int|float|string $label): static
    {
        return $this->with('label', $label);
    }

    public function message(int|float|string $message): static
    {
        return $this->with('message', $message);
    }

    public function returnAddress(string $returnAddress): static
    {
        return $this->with('returnAddress', $returnAddress);
    }

    public function logo(): Logo
    {
        return Brand::Bitcoin->logo();
    }

    public static function parse(string $payload): ?static
    {
        if (preg_match('/^bitcoin:([^?]+)\??(.*)$/isD', $payload, $matches) !== 1) {
            return null;
        }

        $query = static::parameters($matches[2]);
        $amount = $query['amount'] ?? null;
        $unsupported = collect(array_keys($query ?? []))->contains(fn (int|string $key) => preg_match('/^(req-|lightning$)/i', (string) $key) === 1);

        if ($query === null || $unsupported || ($amount !== null && preg_match('/^(\d+(\.\d*)?|\.\d+)$/D', $amount) !== 1)) {
            return null;
        }

        return new static($matches[1], $query['amount'] ?? null, ['label' => $query['label'] ?? null, 'message' => $query['message'] ?? null, 'returnAddress' => $query['r'] ?? null]);
    }

    public function __toString(): string
    {
        return "bitcoin:{$this->address}?".http_build_query(['amount' => $this->amount, 'label' => $this->label, 'message' => $this->message, 'r' => $this->returnAddress], '', '&', PHP_QUERY_RFC3986);
    }

    protected function with(string $field, mixed $value): static
    {
        $fields = [...get_object_vars($this), $field => $value];

        /** @phpstan-ignore argument.type, argument.type, argument.type */
        return new static($fields['address'], $fields['amount'], Arr::only($fields, ['label', 'message', 'returnAddress']));
    }
}
