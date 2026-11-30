<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode;

use ValueError;
use DefectiveCode\QrCode\Encoder\Optimize;
use DefectiveCode\QrCode\DataTypes\DataType;
use DefectiveCode\QrCode\Encoder\Render\Eyes;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Shared\Native\Binary;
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
        public readonly EncoderDriver $encoder = EncoderDriver::Auto,
        public readonly DecoderDriver $decoder = DecoderDriver::Auto,
        public readonly array $modules = Modules::BUILT_IN,
        public readonly array $eyes = Eyes::BUILT_IN,
        public readonly bool $metadata = true,
        public readonly ?string $library = null,
        public readonly bool $download = true,
        public readonly string $downloadUrl = Binary::URL,
        public readonly int $downloadTimeout = 2,
    ) {
        $type = collect($dataTypes)->search(fn (string $class, string $name) => preg_match('/^[a-z][a-z0-9]*$/D', $name) !== 1 || ! is_subclass_of($class, DataType::class));
        /** @phpstan-ignore instanceof.alwaysTrue, booleanOr.alwaysTrue */
        $logo = collect($typeLogoOverrides)->search(fn (mixed $value, int|string $key) => preg_match('/^[a-z][a-z0-9]*(\.[a-z0-9]+)?$/D', (string) $key) !== 1 || ! ($value === false || is_string($value) || $value instanceof Logo));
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
        $optimizeFor = getenv('QRCODE_OPTIMIZE_FOR');
        $encoder = getenv('QRCODE_ENCODER');
        $decoder = getenv('QRCODE_DECODER');
        $metadata = getenv('QRCODE_METADATA');
        $download = getenv('QRCODE_DOWNLOAD');

        return new self(
            optimizeFor: in_array($optimizeFor, [false, ''], true) ? Optimize::Size : Optimize::from(strtolower($optimizeFor)),
            encoder: in_array($encoder, [false, ''], true) ? EncoderDriver::Auto : EncoderDriver::from(strtolower($encoder)),
            decoder: in_array($decoder, [false, ''], true) ? DecoderDriver::Auto : DecoderDriver::from(strtolower($decoder)),
            metadata: in_array($metadata, [false, ''], true) || (filter_var($metadata, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? throw new ValueError(sprintf('"%s" is not a valid QRCODE_METADATA value.', $metadata))),
            library: getenv('QRCODE_NATIVE_LIBRARY') ?: null,
            download: (in_array($download, [false, ''], true) || (filter_var($download, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? throw new ValueError(sprintf('"%s" is not a valid QRCODE_DOWNLOAD value.', $download)))) && getenv('COMPOSER_DEV_MODE') === false,
        );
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
