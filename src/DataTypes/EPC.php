<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\DataTypes\Checksums\Mod97;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;

/** @phpstan-consistent-constructor */
readonly class EPC extends DataType
{
    use Amounts;

    public const array LIMITS = ['name' => 70, 'purpose' => 4, 'reference' => 35, 'text' => 140, 'information' => 70];

    public string $name;

    public string $iban;

    public ?string $bic;

    public ?string $amount;

    public ?string $purpose;

    public ?string $reference;

    public ?string $text;

    public ?string $information;

    public function __construct(string $name, string $iban, ?string $bic = null, int|float|string|null $amount = null, ?string $purpose = null, ?string $reference = null, ?string $text = null, ?string $information = null)
    {
        $normalised = static::plain($amount);
        $violation = static::violation($name, $iban, $bic, $normalised, $purpose, $reference, $text, $information);

        if ($violation !== null) {
            throw $violation;
        }

        $this->name = $name;
        $this->iban = $iban;
        $this->bic = $bic;
        $this->amount = static::cents($normalised);
        $this->purpose = $purpose;
        $this->reference = $reference;
        $this->text = $text;
        $this->information = $information;
    }

    public static function payee(string $name, string $iban): static
    {
        return new static($name, $iban);
    }

    public function bic(string $bic): static
    {
        return $this->with('bic', $bic);
    }

    public function amount(int|float|string $amount): static
    {
        return $this->with('amount', $amount);
    }

    public function purpose(string $purpose): static
    {
        return $this->with('purpose', $purpose);
    }

    public function reference(string $reference): static
    {
        return $this->with('reference', $reference);
    }

    public function text(string $text): static
    {
        return $this->with('text', $text);
    }

    public function information(string $information): static
    {
        return $this->with('information', $information);
    }

    public static function encoding(): string
    {
        return 'UTF-8';
    }

    public static function errorCorrection(): ErrorCorrection
    {
        return ErrorCorrection::Medium;
    }

    public static function boostErrorCorrection(): bool
    {
        return false;
    }

    public static function parse(string $payload): ?static
    {
        $lines = array_pad(preg_split('/\r?\n/', rtrim($payload, "\r\n")) ?: [], 12, '');
        $value = fn (string $line) => $line === '' ? null : $line;

        if (count($lines) > 12 || $lines[0] !== 'BCD' || ! in_array($lines[1], ['001', '002'], true) || preg_match('/^[1-8]$/D', $lines[2]) !== 1 || $lines[3] !== 'SCT' || preg_match('/^(EUR.+)?$/D', $lines[7]) !== 1) {
            return null;
        }

        if (($lines[1] === '001' && $lines[4] === '') || ($lines[2] !== '1' && preg_match('/[^\x00-\x7F]/', $payload) === 1)) {
            return null;
        }

        $arguments = [$lines[5], $lines[6], $value($lines[4]), $value(substr($lines[7], 3)), $value($lines[8]), $value($lines[9]), $value($lines[10]), $value($lines[11])];

        return static::violation(...$arguments) === null ? new static(...$arguments) : null;
    }

    public function __toString(): string
    {
        return static::payload($this->name, $this->iban, $this->bic, $this->amount, $this->purpose, $this->reference, $this->text, $this->information);
    }

    protected static function violation(string $name, string $iban, ?string $bic, ?string $amount, ?string $purpose, ?string $reference, ?string $text, ?string $information): ?InvalidPayload
    {
        $field = collect(['name' => $name, 'purpose' => $purpose, 'reference' => $reference, 'text' => $text, 'information' => $information])
            ->search(fn (?string $value, string $field) => $value !== null && ($value === '' || mb_strlen($value) > self::LIMITS[$field] || preg_match('/[\r\n]/', $value) === 1));

        return match (true) {
            ! Mod97::valid($iban) => InvalidPayload::iban($iban),
            $bic !== null && (preg_match('/^[A-Z0-9]{4}[A-Z]{2}[A-Z0-9]{2}([A-Z0-9]{3})?$/D', $bic) !== 1 || ! Address::registered(substr($bic, 4, 2))) => InvalidPayload::bic($bic),
            $amount !== null && (preg_match('/^\d{1,9}(\.\d{1,2})?$/D', $amount) !== 1 || (float) $amount < 0.01) => InvalidPayload::amount($amount),
            $field !== false => InvalidPayload::field($field, self::LIMITS[$field]),
            $purpose !== null && preg_match('/^[A-Z0-9]{1,4}$/D', $purpose) !== 1 => InvalidPayload::purpose($purpose),
            $reference !== null && str_starts_with($reference, 'RF') && ! Mod97::reference($reference) => InvalidPayload::creditorReference($reference),
            $reference !== null && $text !== null => InvalidPayload::remittance(),
            strlen(static::payload($name, $iban, $bic, $amount, $purpose, $reference, $text, $information)) > 331 => InvalidPayload::length(),
            default => null,
        };
    }

    protected static function payload(string $name, string $iban, ?string $bic, ?string $amount, ?string $purpose, ?string $reference, ?string $text, ?string $information): string
    {
        return rtrim(implode("\n", ['BCD', '002', '1', 'SCT', $bic ?? '', $name, $iban, $amount === null ? '' : 'EUR'.static::cents($amount), $purpose ?? '', $reference ?? '', $text ?? '', $information ?? '']), "\n");
    }
}
