<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

use DefectiveCode\QrCode\Exceptions\InvalidPayload;

/** @phpstan-consistent-constructor */
readonly class EthereumToken extends DataType
{
    use Amounts;

    public const int DIGITS = 78;

    public const string MAXIMUM = '115792089237316195423570985008687907853269984665640564039457584007913129639935';

    public string $token;

    public string $recipient;

    public string $amount;

    public function __construct(string $token, string $recipient, int|string $amount, public int $decimals, public Currency $chain = Currency::Ethereum)
    {
        $normalised = (string) static::decimal($amount);
        $violation = static::violation($token, $recipient, $normalised, $decimals, $chain);

        if ($violation !== null) {
            throw $violation;
        }

        $this->token = Currency::eip55($token);
        $this->recipient = Currency::eip55($recipient);
        $this->amount = $normalised;
    }

    public static function transfer(string $token, string $recipient, int|string $amount, int $decimals): static
    {
        return new static($token, $recipient, $amount, $decimals);
    }

    public function chain(Currency $chain): static
    {
        return $this->with('chain', $chain);
    }

    public static function parse(string $payload): ?static
    {
        if (preg_match('/^(?i:ethereum):(0x[0-9a-fA-F]{40})(?:@(\d{1,6}))?\/transfer\?address=(0x[0-9a-fA-F]{40})&uint256=([0-9.eE+]+)$/D', $payload, $matches) !== 1) {
            return null;
        }

        $chain = collect(Currency::cases())->first(fn (Currency $currency) => (string) $currency->chainId() === ($matches[2] === '' ? '1' : $matches[2]));
        $amount = static::units($matches[4], 0);

        if ($chain === null || $amount === null) {
            return null;
        }

        $arguments = [$matches[1], $matches[3], $amount, 0, $chain];

        return static::violation(...$arguments) === null ? new static(...$arguments) : null;
    }

    public function __toString(): string
    {
        return "ethereum:{$this->token}@{$this->chain->chainId()}/transfer?address={$this->recipient}&uint256=".static::atomic($this->amount, $this->decimals);
    }

    protected static function violation(string $token, string $recipient, string $amount, int $decimals, Currency $chain): ?InvalidPayload
    {
        $address = collect([$token, $recipient])->first(fn (string $address) => ! $chain->valid($address));

        return match (true) {
            ! $chain->evm() => InvalidPayload::chain($chain->name),
            $address !== null => InvalidPayload::address($chain->name, $address),
            $decimals < 0 || $decimals >= self::DIGITS => InvalidPayload::decimals($decimals),
            ! static::fits($amount, $decimals, self::DIGITS - $decimals) || static::exceeds(static::atomic($amount, $decimals), self::MAXIMUM) => InvalidPayload::amount($amount, $decimals),
            default => null,
        };
    }
}
