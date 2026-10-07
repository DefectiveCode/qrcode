<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode;

use DefectiveCode\QrCode\Encoder\Optimize;
use DefectiveCode\QrCode\DataTypes\DataType;
use DefectiveCode\QrCode\Encoder\Render\Eyes;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Encoder\Render\Modules;
use DefectiveCode\QrCode\Encoder\Render\EyeShape;
use DefectiveCode\QrCode\Exceptions\InvalidOptions;
use DefectiveCode\QrCode\Encoder\Render\ModuleShape;

class Config
{
    protected static ?self $current = null;

    /**
     * @param  array<string, class-string<DataType>>  $dataTypes
     * @param  array<string, Logo|string|false>  $typeLogoOverrides
     * @param  array<string, class-string<ModuleShape>|ModuleShape>  $modules
     * @param  array<string, class-string<EyeShape>|EyeShape>  $eyes
     */
    public function __construct(
        public readonly array $dataTypes = DataTypes::TYPES,
        public readonly bool $typeLogos = true,
        public readonly array $typeLogoOverrides = [],
        public readonly Optimize $optimizeFor = Optimize::Size,
        public readonly array $modules = Modules::BUILT_IN,
        public readonly array $eyes = Eyes::BUILT_IN,
    ) {
        $type = collect($dataTypes)->search(fn (string $class, string $name) => preg_match('/^[a-z][a-z0-9]*$/D', $name) !== 1 || ! is_subclass_of($class, DataType::class));
        /** @phpstan-ignore instanceof.alwaysTrue, booleanOr.alwaysTrue */
        $logo = collect($typeLogoOverrides)->search(fn (mixed $value, int|string $key) => preg_match('/^[a-z][a-z0-9]*(\.[a-z0-9]+)?$/D', (string) $key) !== 1 || ! ($value === false || is_string($value) || $value instanceof Logo));
        $invalid = match (true) {
            $type !== false => InvalidOptions::dataType($type),
            $logo !== false => InvalidOptions::typeLogo((string) $logo),
            default => null,
        };

        if ($invalid !== null) {
            throw $invalid;
        }
    }

    public static function fromEnvironment(): self
    {
        $optimizeFor = getenv('QRCODE_OPTIMIZE_FOR');

        return new self(optimizeFor: in_array($optimizeFor, [false, ''], true) ? Optimize::Size : Optimize::from(strtolower($optimizeFor)));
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
