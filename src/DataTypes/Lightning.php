<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;
use DefectiveCode\QrCode\DataTypes\Checksums\Bech32;

/** @phpstan-consistent-constructor */
readonly class Lightning extends DataType
{
    use Amounts;

    public const int LIMIT = 4296;

    public const array PLACES = ['' => 0, 'm' => 3, 'u' => 6, 'n' => 9, 'p' => 12];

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

    public static function parse(string $payload): ?static
    {
        if (preg_match('/^lightning:([0-9a-z]+)$/iD', $payload, $matches) === 1) {
            return static::violation($matches[1], null) === null ? new static($matches[1]) : null;
        }

        if (preg_match('/^bitcoin:([0-9a-z]+)\?(.+)$/isD', $payload, $matches) !== 1) {
            return null;
        }

        $query = array_change_key_case(static::parameters($matches[2]) ?? []);

        if (! isset($query['lightning']) || array_diff(array_keys($query), ['lightning', 'amount']) !== [] || static::violation($query['lightning'], $matches[1]) !== null) {
            return null;
        }

        return static::decimal($query['amount'] ?? null) === static::price($query['lightning']) ? new static($query['lightning'], $matches[1]) : null;
    }

    public function __toString(): string
    {
        return $this->fallback === null
            ? 'LIGHTNING:'.strtoupper($this->invoice)
            : "bitcoin:{$this->fallback}?".http_build_query(['amount' => static::price($this->invoice), 'lightning' => $this->invoice], '', '&', PHP_QUERY_RFC3986);
    }

    protected static function violation(string $invoice, ?string $fallback): ?InvalidPayload
    {
        $read = static::read($invoice);

        return match (true) {
            $read === null => InvalidPayload::invoice($invoice),
            $fallback === null => null,
            ! Currency::Bitcoin->valid($fallback) => InvalidPayload::address(Currency::Bitcoin->name, $fallback),
            $read['network'] !== 'bc' => InvalidPayload::network(),
            $read['amount'] !== null && ! static::fits($read['amount'], Currency::Bitcoin->decimals()) => InvalidPayload::amount($read['amount'], Currency::Bitcoin->decimals()),
            default => null,
        };
    }

    protected static function price(string $invoice): ?string
    {
        $read = static::read($invoice);

        return $read === null ? null : $read['amount'];
    }

    /**
     * @return array{network: string, amount: ?string}|null
     */
    protected static function read(string $invoice): ?array
    {
        $decoded = strlen($invoice) <= self::LIMIT ? Bech32::decode($invoice, limit: false) : null;

        if ($decoded === null || $decoded['variant'] !== 'bech32' || preg_match('/^ln(bc|tbs|tb|bcrt)(?:([1-9]\d{0,17})([munp])?)?$/D', $decoded['hrp'], $matches) !== 1) {
            return null;
        }

        $digits = $matches[2] ?? '';
        $multiplier = $matches[3] ?? '';

        if (($multiplier === 'p' && ! str_ends_with($digits, '0')) || ! static::structured($decoded['data'])) {
            return null;
        }

        return ['network' => $matches[1], 'amount' => $digits === '' ? null : static::shift($digits, self::PLACES[$multiplier])];
    }

    /**
     * @param  list<int>  $words
     */
    protected static function structured(array $words): bool
    {
        $fields = count($words) < 111 ? null : static::tagged(array_slice($words, 7, -104));

        if ($fields === null) {
            return false;
        }

        $types = array_count_values(array_column($fields, 0));
        $sized = collect($fields)->every(fn (array $field) => match ($field[0]) {
            1, 16, 23 => $field[1] === 52,
            19 => $field[1] === 53,
            default => true,
        });

        return $sized && ($types[1] ?? 0) === 1 && ($types[16] ?? 0) === 1 && ($types[13] ?? 0) + ($types[23] ?? 0) === 1;
    }

    /**
     * @param  list<int>  $words
     * @return list<array{int, int}>|null
     */
    protected static function tagged(array $words): ?array
    {
        if ($words === []) {
            return [];
        }

        $length = count($words) < 3 ? null : $words[1] * 32 + $words[2];
        $rest = $length === null || count($words) < 3 + $length ? null : static::tagged(array_slice($words, 3 + $length));

        return $rest === null ? null : [[$words[0], (int) $length], ...$rest];
    }
}
