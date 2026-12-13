<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

use DefectiveCode\QrCode\Exceptions\InvalidPayload;

/** @phpstan-consistent-constructor */
readonly class Geo extends DataType
{
    use Amounts;

    public string $latitude;

    public string $longitude;

    public ?string $altitude;

    public ?string $uncertainty;

    public function __construct(int|float|string $latitude, int|float|string $longitude, int|float|string|null $altitude = null, int|float|string|null $uncertainty = null)
    {
        $this->latitude = (string) static::plain($latitude);
        $this->longitude = (string) static::plain($longitude);
        $this->altitude = static::plain($altitude);
        $this->uncertainty = static::plain($uncertainty);

        $violation = static::violation($this->latitude, $this->longitude, $this->altitude, $this->uncertainty);

        if ($violation !== null) {
            throw $violation;
        }
    }

    public static function at(int|float|string $latitude, int|float|string $longitude): static
    {
        return new static($latitude, $longitude);
    }

    public function altitude(int|float|string $altitude): static
    {
        return $this->with('altitude', $altitude);
    }

    public function uncertainty(int|float|string $uncertainty): static
    {
        return $this->with('uncertainty', $uncertainty);
    }

    public static function parse(string $payload): ?static
    {
        if (preg_match('/^geo:([^,;?]+),([^,;?]+)(?:,([^,;?]+))?((?:;[^;?]*)*)(?:\?.*)?$/isD', $payload, $matches) !== 1) {
            return null;
        }

        $parameters = static::parameters(str_replace(['&', ';'], ['%26', '&'], $matches[4]), form: false);
        $query = array_change_key_case($parameters ?? []);
        $arguments = [$matches[1], $matches[2], $matches[3] === '' ? null : $matches[3], $query['u'] ?? null];

        return $parameters !== null && strtolower($query['crs'] ?? 'wgs84') === 'wgs84' && static::violation(...$arguments) === null ? new static(...$arguments) : null;
    }

    public function __toString(): string
    {
        $altitude = $this->altitude === null ? '' : ",{$this->altitude}";
        $uncertainty = $this->uncertainty === null ? '' : ";u={$this->uncertainty}";

        return "geo:{$this->latitude},{$this->longitude}{$altitude}{$uncertainty}";
    }

    protected static function violation(string $latitude, string $longitude, ?string $altitude, ?string $uncertainty): ?InvalidPayload
    {
        $number = '/^-?\d+(\.\d+)?$/D';
        $invalid = collect([[$latitude, 90], [$longitude, 180], [$altitude, INF]])
            ->first(fn (array $part) => $part[0] !== null && (preg_match($number, $part[0]) !== 1 || abs((float) $part[0]) > $part[1]));

        return match (true) {
            $invalid !== null => InvalidPayload::coordinate((string) $invalid[0]),
            $uncertainty !== null && preg_match('/^\d+(\.\d+)?$/D', $uncertainty) !== 1 => InvalidPayload::uncertainty($uncertainty),
            default => null,
        };
    }
}
