<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode;

use BackedEnum;
use ValueError;
use ReflectionClass;
use DefectiveCode\QrCode\Encoder\Optimize;
use DefectiveCode\QrCode\DataTypes\Currency;
use DefectiveCode\QrCode\DataTypes\DataType;
use DefectiveCode\QrCode\Encoder\Render\Eyes;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Decoder\DecoderDriver;
use DefectiveCode\QrCode\Encoder\EncoderDriver;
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
        public readonly bool $kanji = false,
        public readonly EncoderDriver $encoder = EncoderDriver::Auto,
        public readonly DecoderDriver $decoder = DecoderDriver::Auto,
        public readonly array $modules = Modules::BUILT_IN,
        public readonly array $eyes = Eyes::BUILT_IN,
        public readonly ?string $library = null,
    ) {
        $type = collect($dataTypes)->search(fn (string $class, string $name) => preg_match('/^[a-z][a-z0-9]*$/D', $name) !== 1 || ! is_subclass_of($class, DataType::class) || (new ReflectionClass($class))->isAbstract());
        $keys = [...array_keys($dataTypes), ...array_map(fn (Currency $currency) => "crypto.{$currency->value}", Currency::cases())];
        /** @phpstan-ignore instanceof.alwaysTrue, booleanOr.alwaysTrue */
        $logo = collect($typeLogoOverrides)->search(fn (mixed $value, int|string $key) => ! in_array($key, $keys, true) || ! ($value === false || is_string($value) || $value instanceof Logo));
        $method = collect(array_keys($dataTypes))->intersect(array_map(strtolower(...), get_class_methods(Generator::class)))->first();
        $name = collect([...array_keys($modules), ...array_keys($eyes)])->first(fn (string $name) => $name !== strtolower($name));
        $module = collect($modules)->search(fn (string|ModuleShape $shape) => ! ($shape instanceof ModuleShape || is_subclass_of($shape, ModuleShape::class)));
        $eye = collect($eyes)->search(fn (string|EyeShape $shape) => ! ($shape instanceof EyeShape || is_subclass_of($shape, EyeShape::class)));
        $invalid = match (true) {
            $type !== false => InvalidOptions::dataType($type),
            $method !== null => InvalidOptions::dataTypeMethod($method),
            $logo !== false => InvalidOptions::typeLogo((string) $logo),
            $name !== null => InvalidOptions::shapeName($name),
            $module !== false => InvalidOptions::shape('module', $module, ModuleShape::class),
            $eye !== false => InvalidOptions::shape('eye', $eye, EyeShape::class),
            default => null,
        };

        if ($invalid !== null) {
            throw $invalid;
        }
    }

    public static function fromEnvironment(): self
    {
        $kanji = getenv('QRCODE_KANJI');

        return new self(
            optimizeFor: self::choice('QRCODE_OPTIMIZE_FOR', Optimize::Size),
            kanji: ! in_array($kanji, [false, ''], true) && (filter_var($kanji, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? throw self::unknown('QRCODE_KANJI', $kanji)),
            encoder: self::choice('QRCODE_ENCODER', EncoderDriver::Auto),
            decoder: self::choice('QRCODE_DECODER', DecoderDriver::Auto),
            library: getenv('QRCODE_NATIVE_LIBRARY') ?: null,
        );
    }

    /**
     * @template TChoice of BackedEnum
     *
     * @param  TChoice  $default
     * @return TChoice
     */
    protected static function choice(string $variable, BackedEnum $default): BackedEnum
    {
        $value = getenv($variable);

        return in_array($value, [false, ''], true) ? $default : $default::tryFrom(strtolower($value)) ?? throw self::unknown($variable, $value);
    }

    protected static function unknown(string $variable, string $value): ValueError
    {
        return new ValueError(sprintf('"%s" is not a valid %s value.', $value, $variable));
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
