<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

readonly class VCard extends Contact
{
    public static function parse(string $payload): ?self
    {
        $lines = preg_match('/BEGIN:VCARD\r?\n(.*?)END:VCARD/s', $payload, $matches) === 1 ? static::lines($matches[1]) : [];

        if (! isset($lines['N'])) {
            return null;
        }

        $name = array_map(static::untext(...), array_pad(static::split($lines['N'][0], ';'), 2, ''));
        $text = fn (string $field) => isset($lines[$field]) ? static::untext($lines[$field][0]) : null;

        return new static(
            $name[1],
            $name[0],
            $text('ORG'),
            $text('TITLE'),
            array_map(static::untext(...), $lines['TEL'] ?? []),
            array_map(static::untext(...), $lines['EMAIL'] ?? []),
            $lines['URL'][0] ?? null,
            isset($lines['ADR']) ? implode(', ', array_filter(array_map(static::untext(...), static::split($lines['ADR'][0], ';')), fn (string $part) => $part !== '')) : null,
            $text('NOTE'),
        );
    }

    public function __toString(): string
    {
        return implode("\r\n", array_filter([
            'BEGIN:VCARD',
            'VERSION:3.0',
            'N:'.static::text($this->lastName).';'.static::text($this->firstName).';;;',
            'FN:'.static::text(trim("{$this->firstName} {$this->lastName}")),
            $this->organization === null ? null : 'ORG:'.static::text($this->organization),
            $this->title === null ? null : 'TITLE:'.static::text($this->title),
            ...array_map(fn (string $phone) => 'TEL:'.static::text($phone), $this->phones),
            ...array_map(fn (string $email) => 'EMAIL:'.static::text($email), $this->emails),
            $this->url === null ? null : "URL:{$this->url}",
            $this->address === null ? null : 'ADR:;;'.static::text($this->address).';;;;',
            $this->note === null ? null : 'NOTE:'.static::text($this->note),
            'END:VCARD',
        ], fn (?string $line) => $line !== null));
    }
}
