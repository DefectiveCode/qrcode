<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

use DefectiveCode\QrCode\Exceptions\InvalidPayload;

/** @phpstan-consistent-constructor */
readonly class OneTimePassword extends DataType
{
    public const array ALGORITHMS = ['SHA1', 'SHA256', 'SHA512'];

    public function __construct(
        public string $secret,
        public string $account,
        public ?string $issuer = null,
        public string $algorithm = 'SHA1',
        public int $digits = 6,
        public int $period = 30,
        public ?int $counter = null,
    ) {
        $violation = static::violation($secret, $account, $issuer, $algorithm, $digits, $period, $counter);

        if ($violation !== null) {
            throw $violation;
        }
    }

    public static function totp(string $secret, string $account): static
    {
        return new static($secret, $account);
    }

    public static function hotp(string $secret, string $account, int $counter): static
    {
        return new static($secret, $account, counter: $counter);
    }

    public function issuer(string $issuer): static
    {
        return $this->with('issuer', $issuer);
    }

    public function algorithm(string $algorithm): static
    {
        return $this->with('algorithm', $algorithm);
    }

    public function digits(int $digits): static
    {
        return $this->with('digits', $digits);
    }

    public function period(int $period): static
    {
        return $this->with('period', $period);
    }

    public static function parse(string $payload): ?static
    {
        if (preg_match('/^otpauth:\/\/(totp|hotp)\/([^?]*)\??(.*)$/isD', $payload, $matches) !== 1) {
            return null;
        }

        $hotp = strtolower($matches[1]) === 'hotp';
        $label = explode(':', rawurldecode($matches[2]), 2);
        $query = static::parameters($matches[3]);
        $malformed = $query === null
            || collect(['digits', 'period', 'counter'])->contains(fn (string $key) => isset($query[$key]) && ! ctype_digit($query[$key]))
            || (isset($label[1], $query['issuer']) && $query['issuer'] !== $label[0]);

        if ($malformed) {
            return null;
        }

        $numbers = array_map(fn (string $key) => isset($query[$key]) ? (int) $query[$key] : null, ['digits', 'period', 'counter']);
        $arguments = [strtoupper($query['secret'] ?? ''), ltrim($label[1] ?? $label[0]), $query['issuer'] ?? (isset($label[1]) ? $label[0] : null), strtoupper($query['algorithm'] ?? 'SHA1'), $numbers[0] ?? 6, $numbers[1] ?? 30];

        if ($hotp === ($numbers[2] === null) || static::violation(...$arguments) !== null) {
            return null;
        }

        return new static(...$arguments, counter: $hotp ? $numbers[2] : null);
    }

    public function __toString(): string
    {
        return sprintf('otpauth://%s/%s%s?', $this->counter === null ? 'totp' : 'hotp', $this->issuer === null ? '' : static::uri($this->issuer).':', static::uri($this->account)).http_build_query([
            'secret' => rtrim($this->secret, '='),
            'issuer' => $this->issuer,
            'algorithm' => $this->algorithm === 'SHA1' ? null : $this->algorithm,
            'digits' => $this->digits === 6 ? null : $this->digits,
            'period' => $this->counter !== null || $this->period === 30 ? null : $this->period,
            'counter' => $this->counter,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    protected static function violation(string $secret, string $account, ?string $issuer, string $algorithm, int $digits, int $period, ?int $counter = null): ?InvalidPayload
    {
        $length = strlen(rtrim($secret, '='));

        return match (true) {
            preg_match('/^[A-Z2-7]+=*$/D', $secret) !== 1,
            in_array($length % 8, [1, 3, 6], true),
            $length !== strlen($secret) && strlen($secret) !== (int) ceil($length / 8) * 8 => InvalidPayload::secret(),
            $counter !== null && $counter < 0 => InvalidPayload::counter($counter),
            str_contains($account, ':') || str_contains((string) $issuer, ':') => InvalidPayload::label(),
            ! in_array($algorithm, self::ALGORITHMS, true) => InvalidPayload::algorithm($algorithm),
            ! in_array($digits, [6, 8], true) => InvalidPayload::digits($digits),
            $period < 1 => InvalidPayload::period($period),
            default => null,
        };
    }
}
