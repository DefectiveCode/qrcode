<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode;

use DefectiveCode\QrCode\DataTypes\DataType;
use DefectiveCode\QrCode\Exceptions\InvalidOptions;

class Config
{
    protected static ?self $current = null;

    /**
     * @param  array<string, class-string<DataType>>  $dataTypes
     */
    public function __construct(public readonly array $dataTypes = DataTypes::TYPES)
    {
        $invalid = collect($dataTypes)->search(fn (string $class, string $name) => preg_match('/^[a-z][a-z0-9]*$/D', $name) !== 1 || ! is_subclass_of($class, DataType::class));

        if ($invalid !== false) {
            throw InvalidOptions::dataType($invalid);
        }
    }

    public static function fromEnvironment(): self
    {
        return new self;
    }

    public static function current(): self
    {
        return self::$current ??= self::fromEnvironment();
    }

    public static function use(self $config): void
    {
        self::$current = $config;
    }

    public function with(mixed ...$changes): self
    {
        /** @phpstan-ignore argument.type */
        return new self(...[...get_object_vars($this), ...$changes]);
    }
}
