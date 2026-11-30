<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\DataTypes\Checksums\Mod10;
use DefectiveCode\QrCode\DataTypes\Checksums\Mod97;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;

/** @phpstan-consistent-constructor */
readonly class SwissQrBill extends DataType
{
    use Amounts;

    public const int LIMIT = 997;

    public const int INFORMATION = 140;

    public const array EMPTY = ['', '', '', '', '', '', ''];

    public ?string $amount;

    public function __construct(public string $iban, public Address $creditor, public string $currency = 'CHF', int|float|string|null $amount = null, public ?Address $debtor = null, public ?string $reference = null, public ?string $message = null, public ?string $billInformation = null)
    {
        $normalised = static::plain($amount);
        $violation = static::violation($iban, $creditor, $currency, $normalised, $debtor, $reference, $message, $billInformation);

        if ($violation !== null) {
            throw $violation;
        }

        $this->amount = static::cents($normalised);
    }

    public static function creditor(string $iban, Address $creditor, ?string $reference = null): static
    {
        return new static($iban, $creditor, reference: $reference);
    }

    public function currency(string $currency): static
    {
        return $this->with('currency', $currency);
    }

    public function amount(int|float|string $amount): static
    {
        return $this->with('amount', $amount);
    }

    public function debtor(Address $debtor): static
    {
        return $this->with('debtor', $debtor);
    }

    public function reference(string $reference): static
    {
        return $this->with('reference', $reference);
    }

    public function message(string $message): static
    {
        return $this->with('message', $message);
    }

    public function billInformation(string $billInformation): static
    {
        return $this->with('billInformation', $billInformation);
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

    public static function ignoreScanLimits(): bool
    {
        return true;
    }

    public static function overlay(): Logo
    {
        return Brand::SwissCross->logo(7 / 46, 0);
    }

    public static function parse(string $payload): ?static
    {
        $lines = strlen($payload) <= 4 * self::LIMIT ? preg_split('/\r?\n/', $payload) ?: [] : [];

        if (count($lines) < 31 || count($lines) > 34 || array_slice($lines, 0, 3) !== ['SPC', '0200', '1'] || array_slice($lines, 11, 7) !== self::EMPTY || $lines[30] !== 'EPD' || array_filter(array_slice($lines, 32), fn (string $line) => $line !== '') !== []) {
            return null;
        }

        $creditor = Address::fromLines(array_slice($lines, 4, 7));
        $debtor = array_slice($lines, 20, 7) === self::EMPTY ? null : Address::fromLines(array_slice($lines, 20, 7));
        $value = fn (string $line) => $line === '' ? null : $line;

        if ($creditor === null || ($debtor === null && array_slice($lines, 20, 7) !== self::EMPTY) || static::type($lines[3], $value($lines[28])) !== $lines[27]) {
            return null;
        }

        $arguments = [$lines[3], $creditor, $lines[19], $value($lines[18]), $debtor, $value($lines[28]), $value($lines[29]), $value($lines[31] ?? '')];

        return static::violation(...$arguments) === null ? new static(...$arguments) : null;
    }

    public function __toString(): string
    {
        return static::payload($this->iban, $this->creditor, $this->currency, $this->amount, $this->debtor, $this->reference, $this->message, $this->billInformation);
    }

    protected static function violation(string $iban, Address $creditor, string $currency, ?string $amount, ?Address $debtor, ?string $reference, ?string $message, ?string $billInformation): ?InvalidPayload
    {
        $fields = collect(array_filter(['message' => $message, 'billInformation' => $billInformation], fn (?string $value) => $value !== null));
        $long = $fields->search(fn (string $value) => $value === '' || mb_strlen($value) > self::INFORMATION);
        $foreign = $fields->search(fn (string $value) => preg_match(Address::CHARACTERS, $value) !== 1);

        return match (true) {
            preg_match('/^(CH|LI)\d{7}[A-Z0-9]{12}$/D', $iban) !== 1 || ! Mod97::valid($iban) => InvalidPayload::swissIban($iban),
            ! in_array($currency, ['CHF', 'EUR'], true) => InvalidPayload::currency($currency),
            $amount !== null && (preg_match('/^\d{1,9}(\.\d{1,2})?$/D', $amount) !== 1 || (float) $amount < 0.01) => InvalidPayload::amount($amount),
            ! static::referenced($iban, $reference) => InvalidPayload::reference($reference ?? ''),
            $long !== false => InvalidPayload::field($long, self::INFORMATION),
            $foreign !== false => InvalidPayload::characters($foreign),
            mb_strlen((string) $message.$billInformation) > self::INFORMATION => InvalidPayload::field('message and bill information', self::INFORMATION),
            $billInformation !== null && ! str_starts_with($billInformation, '//') => InvalidPayload::billInformation(),
            strlen(static::payload($iban, $creditor, $currency, $amount, $debtor, $reference, $message, $billInformation)) > self::LIMIT => InvalidPayload::swissLength(self::LIMIT),
            default => null,
        };
    }

    protected static function referenced(string $iban, ?string $reference): bool
    {
        return match (static::type($iban, $reference)) {
            'QRR' => $reference !== null && preg_match('/^(?!0{27})\d{27}$/D', $reference) === 1 && Mod10::check(substr($reference, 0, 26)) === (int) $reference[26],
            'SCOR' => Mod97::reference((string) $reference),
            default => true,
        };
    }

    protected static function type(string $iban, ?string $reference): string
    {
        $qr = (int) substr($iban, 4, 5) >= 30000 && (int) substr($iban, 4, 5) <= 31999;

        return match (true) {
            $qr => 'QRR',
            $reference === null => 'NON',
            default => 'SCOR',
        };
    }

    protected static function payload(string $iban, Address $creditor, string $currency, ?string $amount, ?Address $debtor, ?string $reference, ?string $message, ?string $billInformation): string
    {
        return implode("\n", [
            'SPC',
            '0200',
            '1',
            $iban,
            ...$creditor->lines(),
            ...self::EMPTY,
            static::cents($amount) ?? '',
            $currency,
            ...($debtor?->lines() ?? self::EMPTY),
            static::type($iban, $reference),
            $reference ?? '',
            $message ?? '',
            'EPD',
            ...($billInformation === null ? [] : [$billInformation]),
        ]);
    }
}
