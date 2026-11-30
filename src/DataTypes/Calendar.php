<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

use DateTimeZone;
use DateTimeImmutable;
use DateTimeInterface;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;

/** @phpstan-consistent-constructor */
readonly class Calendar extends DataType
{
    use Escapes;

    public const string FORMAT = 'Ymd\THis\Z';

    public string $summary;

    public DateTimeImmutable $start;

    public ?DateTimeImmutable $end;

    public ?string $location;

    public ?string $description;

    public ?string $url;

    public function __construct(string $summary, DateTimeInterface $start, ?DateTimeInterface $end = null, ?string $location = null, ?string $description = null, ?string $url = null)
    {
        $this->start = static::utc($start);
        $this->end = $end === null ? null : static::utc($end);

        $violation = static::violation($url, $this->start, $this->end);

        if ($violation !== null) {
            throw $violation;
        }

        $this->summary = $summary;
        $this->location = $location;
        $this->description = $description;
        $this->url = $url;
    }

    public static function event(string $summary, DateTimeInterface $start): static
    {
        return new static($summary, $start);
    }

    public function end(DateTimeInterface $end): static
    {
        return $this->with('end', $end);
    }

    public function location(string $location): static
    {
        return $this->with('location', $location);
    }

    public function description(string $description): static
    {
        return $this->with('description', $description);
    }

    public function url(string $url): static
    {
        return $this->with('url', $url);
    }

    public static function parse(string $payload): ?static
    {
        $lines = static::component($payload, 'VEVENT');
        $start = static::date($lines['DTSTART'][0] ?? '');
        $end = isset($lines['DTEND']) ? static::date($lines['DTEND'][0]) : null;

        if (! isset($lines['SUMMARY']) || $start === null || (isset($lines['DTEND']) && $end === null) || static::violation($lines['URL'][0] ?? null, $start, $end) !== null) {
            return null;
        }

        return new static(
            static::untext($lines['SUMMARY'][0]),
            $start,
            $end,
            isset($lines['LOCATION']) ? static::untext($lines['LOCATION'][0]) : null,
            isset($lines['DESCRIPTION']) ? static::untext($lines['DESCRIPTION'][0]) : null,
            $lines['URL'][0] ?? null,
        );
    }

    public function __toString(): string
    {
        $event = [
            'SUMMARY:'.static::text($this->summary),
            'DTSTART:'.$this->start->format(self::FORMAT),
            $this->end === null ? null : 'DTEND:'.$this->end->format(self::FORMAT),
            $this->location === null ? null : 'LOCATION:'.static::text($this->location),
            $this->description === null ? null : 'DESCRIPTION:'.static::text($this->description),
            $this->url === null ? null : "URL:{$this->url}",
        ];

        return static::content([
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Defective Code//QR Code//EN',
            'BEGIN:VEVENT',
            'UID:'.hash('xxh128', implode("\n", array_filter($event))),
            'DTSTAMP:'.$this->start->format(self::FORMAT),
            ...$event,
            'END:VEVENT',
            'END:VCALENDAR',
        ]);
    }

    protected static function violation(?string $url, DateTimeImmutable $start, ?DateTimeImmutable $end): ?InvalidPayload
    {
        return match (true) {
            $url !== null && preg_match('/[\r\n]/', $url) === 1 => InvalidPayload::line('url'),
            $end !== null && $end->format(self::FORMAT) <= $start->format(self::FORMAT) => InvalidPayload::calendarEnd(),
            default => null,
        };
    }

    protected static function utc(DateTimeInterface $date): DateTimeImmutable
    {
        return DateTimeImmutable::createFromInterface($date)->setTimezone(new DateTimeZone('UTC'));
    }

    protected static function date(string $value): ?DateTimeImmutable
    {
        $date = preg_match('/^\d{8}T\d{6}Z$/D', $value) === 1 ? DateTimeImmutable::createFromFormat(self::FORMAT, $value, new DateTimeZone('UTC')) : false;

        return $date !== false && $date->format(self::FORMAT) === $value ? $date : null;
    }
}
