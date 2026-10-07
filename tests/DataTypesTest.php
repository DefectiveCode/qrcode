<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests;

use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\DataTypes;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;
use DefectiveCode\QrCode\Tests\Fixtures\DataTypes\Memo;
use DefectiveCode\QrCode\Tests\Fixtures\DataTypes\Note;

class DataTypesTest extends TestCase
{
    public function testItNamesARegisteredTypeCaseInsensitively(): void
    {
        DataTypes::register('Note', Note::class);

        $this->assertSame(Note::class, DataTypes::named('NOTE'));
        $this->assertSame(Note::class, DataTypes::named('note'));
        $this->assertNull(DataTypes::named('notReal'));
    }

    public function testTearDownRestoresTheDefaults(): void
    {
        $this->assertSame(DataTypes::TYPES, Config::current()->dataTypes);
    }

    public function testItDetectsCustomTypesInRegistrationOrder(): void
    {
        DataTypes::register('note', Note::class);
        DataTypes::register('memo', Memo::class);

        $this->assertEquals(new Note('hi'), DataTypes::detect('NOTE:hi'));
        $this->assertEquals(new Memo(''), DataTypes::detect('NOTE:'));
        $this->assertNull(DataTypes::detect('hello'));
    }

    public function testSettersReturnANewValidatedInstance(): void
    {
        $a = Note::of('a');
        $b = $a->text('b')->author('Ada');

        $this->assertSame('NOTE:a', (string) $a);
        $this->assertNull($a->author);
        $this->assertEquals(new Note('b', 'Ada'), $b);

        $this->expectException(InvalidPayload::class);

        $a->text('');
    }
}
