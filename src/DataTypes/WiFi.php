<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

use DefectiveCode\QrCode\Exceptions\InvalidPayload;

/** @phpstan-consistent-constructor */
readonly class WiFi extends DataType
{
    use Escapes;

    public ?string $ssid;

    public ?string $encryption;

    public ?string $password;

    public bool $hidden;

    public ?string $eap;

    public ?string $anonymousIdentity;

    public ?string $identity;

    public ?string $phase2;

    public ?int $transitionDisable;

    /**
     * @param  array{ssid?: int|string|null, encryption?: int|string|null, password?: int|string|null, hidden?: bool|int|string|null, eap?: ?string, anonymousIdentity?: int|string|null, identity?: int|string|null, phase2?: ?string, transitionDisable?: int|string|null}  $config
     */
    public function __construct(array $config = [])
    {
        $this->ssid = static::string($config['ssid'] ?? null);
        $this->encryption = static::string($config['encryption'] ?? null);
        $this->password = static::string($config['password'] ?? null);
        $this->hidden = filter_var($config['hidden'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $this->eap = $config['eap'] ?? null;
        $this->anonymousIdentity = static::string($config['anonymousIdentity'] ?? null);
        $this->identity = static::string($config['identity'] ?? null);
        $this->phase2 = $config['phase2'] ?? null;
        $this->transitionDisable = isset($config['transitionDisable'])
            ? filter_var($config['transitionDisable'], FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE) ?? throw InvalidPayload::transitionDisable($config['transitionDisable'])
            : null;

        $violation = static::violation($this->transitionDisable, $this->eap, $this->identity);

        if ($violation !== null) {
            throw $violation;
        }
    }

    public static function network(int|string $ssid): static
    {
        return new static(['ssid' => $ssid]);
    }

    public function encryption(string $encryption): static
    {
        return $this->with('encryption', $encryption);
    }

    public function password(int|string $password): static
    {
        return $this->with('password', $password);
    }

    public function hidden(bool $hidden = true): static
    {
        return $this->with('hidden', $hidden);
    }

    public function enterprise(string $method, string $identity, ?string $anonymousIdentity = null, ?string $phase2 = null): static
    {
        return $this->rebuild(['encryption' => str_contains((string) $this->encryption, 'EAP') ? $this->encryption : 'WPA2-EAP', 'eap' => $method, 'identity' => $identity, 'anonymousIdentity' => $anonymousIdentity, 'phase2' => $phase2]);
    }

    public function transitionDisable(int $transitionDisable): static
    {
        return $this->with('transitionDisable', $transitionDisable);
    }

    public static function parse(string $payload): ?static
    {
        $fields = str_starts_with($payload, 'WIFI:')
            ? collect(static::fields(substr($payload, 5)))->map(fn (array $values, string $key) => static::unmecard(in_array($key, ['S', 'P'], true) ? static::unquoted($values[0]) : $values[0]))->all()
            : null;

        if ($fields === null || ($fields['S'] ?? '') === '' || (isset($fields['R']) && preg_match('/^[0-9a-f]$/iD', $fields['R']) !== 1)) {
            return null;
        }

        $transitionDisable = isset($fields['R']) ? (int) hexdec($fields['R']) : null;

        return static::violation($transitionDisable, $fields['E'] ?? null, $fields['I'] ?? null) === null ? new static([
            'ssid' => $fields['S'],
            'encryption' => $fields['T'] ?? null,
            'password' => $fields['P'] ?? null,
            'hidden' => $fields['H'] ?? null,
            'eap' => $fields['E'] ?? null,
            'anonymousIdentity' => $fields['A'] ?? null,
            'identity' => $fields['I'] ?? null,
            'phase2' => $fields['PH2'] ?? null,
            'transitionDisable' => $transitionDisable,
        ]) : null;
    }

    public function __toString(): string
    {
        return static::record('WIFI', array_values(collect([
            'T' => $this->encryption,
            'R' => $this->transitionDisable === null ? null : dechex($this->transitionDisable),
            'S' => $this->ssid,
            'P' => $this->password,
            'H' => $this->hidden ? 'true' : null,
            'E' => $this->eap,
            'A' => $this->anonymousIdentity,
            'I' => $this->identity,
            'PH2' => $this->phase2,
        ])->map(fn (?string $value, string $key) => [$key, $value === null ? null : static::mecard($value)])->all()));
    }

    protected static function unquoted(string $value): string
    {
        return (string) preg_replace('/^"((?:[^"\\\\]++|\\\\.)*+)"$/sD', '$1', $value);
    }

    protected static function violation(?int $transitionDisable, ?string $eap, ?string $identity): ?InvalidPayload
    {
        return match (true) {
            $transitionDisable !== null && ($transitionDisable < 0 || $transitionDisable > 15) => InvalidPayload::transitionDisable($transitionDisable),
            $eap !== null && ($identity ?? '') === '' => InvalidPayload::identity(),
            default => null,
        };
    }

    protected function with(string $field, mixed $value): static
    {
        return $this->rebuild([$field => $value]);
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    protected function rebuild(array $changes): static
    {
        /** @phpstan-ignore argument.type */
        return new static([...get_object_vars($this), ...$changes]);
    }
}
