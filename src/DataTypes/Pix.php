<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

use DefectiveCode\QrCode\Exceptions\InvalidPayload;

/** @phpstan-consistent-constructor */
readonly class Pix extends DataType
{
    public const string GUI = 'br.gov.bcb.pix';

    public const array LIMITS = ['key' => 77, 'name' => 25, 'city' => 15];

    public ?string $amount;

    public function __construct(public string $key, public string $name, public string $city, int|float|string|null $amount = null, public ?string $txid = null, public ?string $description = null, public bool $singleUse = false)
    {
        $normalised = is_float($amount) ? number_format($amount, 2, '.', '') : static::string($amount);
        $violation = static::violation($key, $name, $city, $normalised, $txid, $description);

        if ($violation !== null) {
            throw $violation;
        }

        $this->amount = $normalised === null ? null : number_format((float) $normalised, 2, '.', '');
    }

    public static function key(string $key, string $name, string $city): static
    {
        return new static($key, $name, $city);
    }

    public function amount(int|float|string $amount): static
    {
        return $this->with('amount', $amount);
    }

    public function txid(string $txid): static
    {
        return $this->with('txid', $txid);
    }

    public function description(string $description): static
    {
        return $this->with('description', $description);
    }

    public function singleUse(): static
    {
        return $this->with('singleUse', true);
    }

    public static function parse(string $payload): ?self
    {
        $tags = Emvco::parse($payload)->tags ?? [];
        $account = is_array($tags[26] ?? null) ? $tags[26] : [];
        $additional = is_array($tags[62] ?? null) ? $tags[62] : [];
        $txid = ($additional['05'] ?? null) === '***' ? null : $additional['05'] ?? null;
        $text = fn (int $id) => is_string($tags[$id] ?? null) ? $tags[$id] : null;
        $singleUse = ($tags['01'] ?? null) === '12';
        $arguments = [$account['01'] ?? '', $text(59) ?? '', $text(60) ?? '', $text(54), $txid, $account['02'] ?? null];

        return static::violation(...$arguments) === null && Emvco::sorted(static::emvco(...$arguments, singleUse: $singleUse)->tags) === Emvco::sorted(collect($tags)->reject(fn (string|array $value, int|string $id) => $id === '01' && $value === '11')->all()) ? new static(...$arguments, singleUse: $singleUse) : null;
    }

    public function __toString(): string
    {
        return (string) static::emvco($this->key, $this->name, $this->city, $this->amount, $this->txid, $this->description, $this->singleUse);
    }

    protected static function emvco(string $key, string $name, string $city, ?string $amount, ?string $txid, ?string $description, bool $singleUse = false): Emvco
    {
        return new Emvco(array_filter([
            '00' => '01',
            '01' => $singleUse ? '12' : null,
            26 => array_filter(['00' => self::GUI, '01' => $key, '02' => $description], fn (?string $value) => $value !== null),
            52 => '0000',
            53 => '986',
            54 => $amount,
            58 => 'BR',
            59 => $name,
            60 => $city,
            62 => ['05' => $txid ?? '***'],
        ], fn (string|array|null $value) => $value !== null));
    }

    protected static function violation(string $key, string $name, string $city, ?string $amount, ?string $txid, ?string $description): ?InvalidPayload
    {
        $limits = [...self::LIMITS, 'description' => 73 - strlen($key)];
        $field = collect(['key' => $key, 'name' => $name, 'city' => $city, 'description' => $description])
            ->search(fn (?string $value, string $field) => $value !== null && (strlen($value) > $limits[$field] || preg_match('/^[\x20-\x7E]+$/D', $value) !== 1));

        return match (true) {
            $field !== false => InvalidPayload::field($field, $limits[$field]),
            $amount !== null && (preg_match('/^\d{1,10}(\.\d{1,2})?$/D', $amount) !== 1 || (float) $amount <= 0) => InvalidPayload::amount($amount),
            $txid !== null && preg_match('/^[A-Za-z0-9]{1,25}$/D', $txid) !== 1 => InvalidPayload::field('txid', 25),
            default => null,
        };
    }
}
