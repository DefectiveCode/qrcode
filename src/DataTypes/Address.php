<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

use DateTimeZone;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;

readonly class Address
{
    public const array LIMITS = ['name' => 70, 'street' => 70, 'building' => 16, 'postalCode' => 16, 'town' => 35];

    public const array ZONELESS_COUNTRIES = ['BV', 'HM', 'XK'];

    public const string CHARACTERS = '/^[\x{20}-\x{7E}\x{A0}-\x{17F}\x{218}-\x{21B}\x{20AC}]*$/uD';

    public function __construct(public string $name, public ?string $street, public ?string $building, public string $postalCode, public string $town, public string $country)
    {
        $violation = static::violation($name, $street, $building, $postalCode, $town, $country);

        if ($violation !== null) {
            throw $violation;
        }
    }

    /**
     * @param  list<string>  $lines
     */
    public static function fromLines(array $lines): ?self
    {
        [$type, $name, $street, $building, $postalCode, $town, $country] = array_pad($lines, 7, '');
        $arguments = [$name, $street === '' ? null : $street, $building === '' ? null : $building, $postalCode, $town, $country];

        return $type === 'S' && static::violation(...$arguments) === null ? new self(...$arguments) : null;
    }

    public static function registered(string $country): bool
    {
        return preg_match('/^[A-Z]{2}$/D', $country) === 1 && (in_array($country, self::ZONELESS_COUNTRIES, true) || DateTimeZone::listIdentifiers(DateTimeZone::PER_COUNTRY, $country) !== []);
    }

    /**
     * @return list<string>
     */
    public function lines(): array
    {
        return ['S', $this->name, $this->street ?? '', $this->building ?? '', $this->postalCode, $this->town, $this->country];
    }

    protected static function violation(string $name, ?string $street, ?string $building, string $postalCode, string $town, string $country): ?InvalidPayload
    {
        $fields = collect(array_filter(['name' => $name, 'street' => $street, 'building' => $building, 'postalCode' => $postalCode, 'town' => $town], fn (?string $value) => $value !== null));
        $long = $fields->search(fn (string $value, string $field) => $value === '' || mb_strlen($value) > self::LIMITS[$field]);
        $foreign = $fields->search(fn (string $value) => preg_match(self::CHARACTERS, $value) !== 1);

        return match (true) {
            $long !== false => InvalidPayload::field($long, self::LIMITS[$long]),
            $foreign !== false => InvalidPayload::characters($foreign),
            ! static::registered($country) => InvalidPayload::country($country),
            default => null,
        };
    }
}
