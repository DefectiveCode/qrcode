<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

use DefectiveCode\QrCode\Exceptions\InvalidPayload;

/** @phpstan-consistent-constructor */
readonly class PromptPay extends DataType
{
    public const string AID = 'A000000677010111';

    public ?string $amount;

    public function __construct(public string $account, int|float|string|null $amount = null)
    {
        $normalised = is_float($amount) ? number_format($amount, 2, '.', '') : static::string($amount);
        $violation = static::violation($account, $normalised);

        if ($violation !== null) {
            throw $violation;
        }

        $this->amount = $normalised === null ? null : number_format((float) $normalised, 2, '.', '');
    }

    public static function account(string $account): static
    {
        return new static($account);
    }

    public function amount(int|float|string $amount): static
    {
        return $this->with('amount', $amount);
    }

    public static function parse(string $payload): ?self
    {
        $tags = Emvco::parse($payload)->tags ?? [];
        $merchant = is_array($tags[29] ?? null) ? $tags[29] : [];
        $target = $merchant['01'] ?? $merchant['02'] ?? '';
        $arguments = [isset($merchant['01']) ? '0'.substr($target, 4) : $target, is_string($tags[54] ?? null) ? $tags[54] : null];

        return static::violation(...$arguments) === null && collect(static::emvco(...$arguments)->tags)->sortKeys()->all() === collect($tags)->sortKeys()->all() ? new static(...$arguments) : null;
    }

    public function __toString(): string
    {
        return (string) static::emvco($this->account, $this->amount);
    }

    protected static function emvco(string $account, ?string $amount): Emvco
    {
        return new Emvco(array_filter([
            '00' => '01',
            '01' => $amount === null ? '11' : '12',
            29 => strlen($account) === 13 ? ['00' => self::AID, '02' => $account] : ['00' => self::AID, '01' => '0066'.substr($account, 1)],
            58 => 'TH',
            53 => '764',
            54 => $amount,
        ], fn (string|array|null $value) => $value !== null));
    }

    protected static function violation(string $account, ?string $amount): ?InvalidPayload
    {
        return match (true) {
            preg_match('/^(0\d{9}|\d{13})$/D', $account) !== 1 => InvalidPayload::account($account),
            $amount !== null && (preg_match('/^\d{1,10}(\.\d{1,2})?$/D', $amount) !== 1 || (float) $amount <= 0) => InvalidPayload::amount($amount),
            default => null,
        };
    }
}
