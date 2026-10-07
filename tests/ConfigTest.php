<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests;

use stdClass;
use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\DataTypes;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Exceptions\InvalidOptions;
use DefectiveCode\QrCode\Tests\Fixtures\DataTypes\Note;

class ConfigTest extends TestCase
{
    public function testItDefaultsToTheBuiltInDataTypes(): void
    {
        $this->assertSame(DataTypes::TYPES, Config::current()->dataTypes);
    }

    public function testItSwapsTheCurrentConfigAndRebuildsThroughTheConstructor(): void
    {
        $config = Config::current()->with(dataTypes: ['note' => Note::class]);

        Config::use($config);

        $this->assertSame($config, Config::current());
        $this->assertSame(['note' => Note::class], Config::current()->dataTypes);
    }

    /**
     * @param  array<string, string>  $dataTypes
     */
    #[DataProvider('invalid')]
    public function testItRejectsAnInvalidDataTypeName(array $dataTypes, string $name): void
    {
        $this->expectException(InvalidOptions::class);
        $this->expectExceptionMessage("The data type \"{$name}\" needs a lowercase alphanumeric name starting with a letter and a class extending DataType.");

        /** @phpstan-ignore argument.type */
        new Config(dataTypes: $dataTypes);
    }

    public function testWithRevalidates(): void
    {
        $this->expectException(InvalidOptions::class);

        Config::current()->with(dataTypes: ['x' => stdClass::class]);
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function invalid(): array
    {
        return [
            'space in name' => [['Bad Name' => Note::class], 'Bad Name'],
            'not a data type' => [['x' => stdClass::class], 'x'],
        ];
    }
}
