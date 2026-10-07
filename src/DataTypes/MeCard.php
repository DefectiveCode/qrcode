<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

readonly class MeCard extends Contact
{
    public static function parse(string $payload): ?self
    {
        return match (true) {
            str_starts_with($payload, 'MECARD:') => static::fromMecard(static::fields(substr($payload, 7))),
            str_starts_with($payload, 'BIZCARD:') => static::fromBizcard(static::fields(substr($payload, 8))),
            default => null,
        };
    }

    public function __toString(): string
    {
        return 'MECARD:'.collect([
            ['N', static::mecard($this->lastName).','.static::mecard($this->firstName)],
            ['ORG', $this->organization === null ? null : static::mecard($this->organization)],
            ['TITLE', $this->title === null ? null : static::mecard($this->title)],
            ...array_map(fn (string $phone) => ['TEL', static::mecard($phone)], $this->phones),
            ...array_map(fn (string $email) => ['EMAIL', static::mecard($email)], $this->emails),
            ['URL', $this->url === null ? null : static::mecard($this->url)],
            ['ADR', $this->address === null ? null : static::mecard($this->address)],
            ['NOTE', $this->note === null ? null : static::mecard($this->note)],
        ])->filter(fn (array $field) => $field[1] !== null)->map(fn (array $field) => "{$field[0]}:{$field[1]};")->implode('').';';
    }

    /**
     * @param  array<string, list<string>>  $fields
     */
    protected static function fromMecard(array $fields): ?self
    {
        if (! isset($fields['N'])) {
            return null;
        }

        $name = array_map(static::unmecard(...), array_pad(static::split($fields['N'][0], ','), 2, ''));
        $field = fn (string $key) => isset($fields[$key]) ? static::unmecard($fields[$key][0]) : null;

        return new static($name[1], $name[0], $field('ORG'), $field('TITLE'), array_map(static::unmecard(...), $fields['TEL'] ?? []), array_map(static::unmecard(...), $fields['EMAIL'] ?? []), $field('URL'), $field('ADR'), $field('NOTE'));
    }

    /**
     * @param  array<string, list<string>>  $fields
     */
    protected static function fromBizcard(array $fields): ?self
    {
        if (! isset($fields['N']) && ! isset($fields['X'])) {
            return null;
        }

        $field = fn (string $key) => isset($fields[$key]) ? static::unmecard($fields[$key][0]) : null;

        return new static($field('N') ?? '', $field('X') ?? '', $field('C'), $field('T'), array_map(static::unmecard(...), [...$fields['B'] ?? [], ...$fields['M'] ?? [], ...$fields['F'] ?? []]), array_map(static::unmecard(...), $fields['E'] ?? []), null, $field('A'));
    }
}
