<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

/** @phpstan-consistent-constructor */
readonly class WiFi extends DataType
{
    use Escapes;

    public ?string $ssid;

    public ?string $encryption;

    public ?string $password;

    public bool $hidden;

    /**
     * @param  array{ssid?: int|string|null, encryption?: int|string|null, password?: int|string|null, hidden?: bool|int|string|null}  $config
     */
    public function __construct(array $config = [])
    {
        $this->ssid = static::string($config['ssid'] ?? null);
        $this->encryption = static::string($config['encryption'] ?? null);
        $this->password = static::string($config['password'] ?? null);
        $this->hidden = filter_var($config['hidden'] ?? false, FILTER_VALIDATE_BOOLEAN);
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

    public static function parse(string $payload): ?self
    {
        if (! str_starts_with($payload, 'WIFI:')) {
            return null;
        }

        $fields = array_map(fn (array $values) => static::unmecard($values[0]), static::fields(substr($payload, 5)));

        return new static(['ssid' => $fields['S'] ?? null, 'encryption' => $fields['T'] ?? null, 'password' => $fields['P'] ?? null, 'hidden' => $fields['H'] ?? null]);
    }

    public function __toString(): string
    {
        return 'WIFI:'.collect(array_filter(['T' => $this->encryption, 'S' => $this->ssid, 'P' => $this->password, 'H' => $this->hidden ? 'true' : null], fn (?string $value) => $value !== null))
            ->map(fn (string $value, string $key) => "{$key}:".static::mecard($value).';')
            ->implode('').';';
    }

    protected function with(string $field, mixed $value): static
    {
        /** @phpstan-ignore argument.type */
        return new static([...get_object_vars($this), $field => $value]);
    }
}
