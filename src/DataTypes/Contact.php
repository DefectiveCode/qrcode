<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

use DefectiveCode\QrCode\Exceptions\InvalidPayload;

/** @phpstan-consistent-constructor */
abstract readonly class Contact extends DataType
{
    use Escapes;

    /**
     * @param  list<string>  $phones
     * @param  list<string>  $emails
     */
    public function __construct(
        public string $firstName,
        public string $lastName,
        public ?string $organization = null,
        public ?string $title = null,
        public array $phones = [],
        public array $emails = [],
        public ?string $url = null,
        public ?string $address = null,
        public ?string $note = null,
    ) {
        $violation = static::violation($url);

        if ($violation !== null) {
            throw $violation;
        }
    }

    protected static function violation(?string $url): ?InvalidPayload
    {
        return $url !== null && preg_match('/[\r\n]/', $url) === 1 ? InvalidPayload::line('url') : null;
    }

    public static function named(string $firstName, string $lastName): static
    {
        return new static($firstName, $lastName);
    }

    public function organization(string $organization): static
    {
        return $this->with('organization', $organization);
    }

    public function title(string $title): static
    {
        return $this->with('title', $title);
    }

    public function phones(string ...$phones): static
    {
        return $this->with('phones', array_values($phones));
    }

    public function emails(string ...$emails): static
    {
        return $this->with('emails', array_values($emails));
    }

    public function url(string $url): static
    {
        return $this->with('url', $url);
    }

    public function address(string $address): static
    {
        return $this->with('address', $address);
    }

    public function note(string $note): static
    {
        return $this->with('note', $note);
    }
}
