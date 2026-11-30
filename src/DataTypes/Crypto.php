<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;

/** @phpstan-consistent-constructor */
readonly class Crypto extends DataType
{
    use Amounts;

    public string $address;

    public ?string $amount;

    public function __construct(public Currency $currency, string $address, int|float|string|null $amount = null, public ?string $label = null, public ?string $message = null)
    {
        $normalised = static::decimal($amount);
        $violation = static::violation($currency, $address, $normalised, $label, $message);

        if ($violation !== null) {
            throw $violation;
        }

        $this->address = $currency->normalised($address);
        $this->amount = $normalised;
    }

    public static function bitcoin(string $address): static
    {
        return new static(Currency::Bitcoin, $address);
    }

    public static function litecoin(string $address): static
    {
        return new static(Currency::Litecoin, $address);
    }

    public static function dogecoin(string $address): static
    {
        return new static(Currency::Dogecoin, $address);
    }

    public static function bitcoinCash(string $address): static
    {
        return new static(Currency::BitcoinCash, $address);
    }

    public static function ethereum(string $address): static
    {
        return new static(Currency::Ethereum, $address);
    }

    public static function polygon(string $address): static
    {
        return new static(Currency::Polygon, $address);
    }

    public static function bnbSmartChain(string $address): static
    {
        return new static(Currency::BnbSmartChain, $address);
    }

    public static function arbitrum(string $address): static
    {
        return new static(Currency::Arbitrum, $address);
    }

    public static function optimism(string $address): static
    {
        return new static(Currency::Optimism, $address);
    }

    public static function base(string $address): static
    {
        return new static(Currency::Base, $address);
    }

    public static function avalanche(string $address): static
    {
        return new static(Currency::Avalanche, $address);
    }

    public static function monero(string $address): static
    {
        return new static(Currency::Monero, $address);
    }

    public static function solana(string $address): static
    {
        return new static(Currency::Solana, $address);
    }

    public function amount(int|float|string $amount): static
    {
        return $this->with('amount', $amount);
    }

    public function label(string $label): static
    {
        return $this->with('label', $label);
    }

    public function message(string $message): static
    {
        return $this->with('message', $message);
    }

    public function logo(): ?Logo
    {
        return match ($this->currency) {
            Currency::Bitcoin => Brand::Bitcoin->logo(),
            Currency::Ethereum => Brand::Ethereum->logo(),
            Currency::Monero => Brand::Monero->logo(),
            Currency::BitcoinCash => Brand::BitcoinCash->logo(),
            Currency::Dogecoin => Brand::Dogecoin->logo(),
            default => null,
        };
    }

    public function logoKey(): string
    {
        return "crypto.{$this->currency->value}";
    }

    public static function parse(string $payload): ?static
    {
        if (preg_match('/^([a-z]+):([0-9A-Za-z]+)(?:@(\d{1,6}))?(?:\?(.+))?$/isD', $payload, $matches) !== 1) {
            return null;
        }

        $scheme = strtolower($matches[1]);
        $chain = ($matches[3] ?? '') === '' && $scheme === 'ethereum' ? '1' : $matches[3] ?? '';
        $currency = collect(Currency::cases())->first(fn (Currency $currency) => $currency->scheme() === $scheme && (string) $currency->chainId() === $chain);
        $parameters = static::parameters($matches[4] ?? '', form: false);

        if ($currency === null || $parameters === null) {
            return null;
        }

        $query = $currency->evm() ? $parameters : array_change_key_case($parameters);
        $keys = $currency->keys();

        if (array_diff(array_keys($query), array_filter($keys)) !== []) {
            return null;
        }

        $raw = $query[$keys['amount']] ?? null;
        $amount = $currency->evm() && $raw !== null ? static::units($raw, $currency->decimals()) : $raw;
        $arguments = [$currency, $matches[2], $amount, $keys['label'] === null ? null : $query[$keys['label']] ?? null, $keys['message'] === null ? null : $query[$keys['message']] ?? null];

        return ($raw === null || $amount !== null) && static::violation(...$arguments) === null ? new static(...$arguments) : null;
    }

    public function __toString(): string
    {
        $keys = $this->currency->keys();
        $amount = $this->amount !== null && $this->currency->evm() ? static::atomic($this->amount, $this->currency->decimals()) : $this->amount;
        $query = collect(array_filter(['amount' => $amount, 'label' => $this->label, 'message' => $this->message], fn (?string $value) => $value !== null))
            ->map(fn (string $value, string $field) => "{$keys[$field]}=".static::uri($value))
            ->implode('&');
        $chain = $this->currency->chainId() === null ? '' : "@{$this->currency->chainId()}";

        return "{$this->currency->scheme()}:{$this->address}{$chain}".($query === '' ? '' : "?{$query}");
    }

    protected static function violation(Currency $currency, string $address, ?string $amount, ?string $label, ?string $message): ?InvalidPayload
    {
        $field = collect(['label' => $label, 'message' => $message])->search(fn (?string $value, string $field) => $value !== null && $currency->keys()[$field] === null);

        return match (true) {
            ! $currency->valid($address) => InvalidPayload::address($currency->name, $address),
            $amount !== null && (! static::fits($amount, $currency->decimals()) || ($currency->maximum() !== null && static::exceeds(static::atomic($amount, $currency->decimals()), $currency->maximum()))) => InvalidPayload::amount($amount, $currency->decimals()),
            $field !== false => InvalidPayload::unsupported($field, $currency->name),
            default => null,
        };
    }
}
