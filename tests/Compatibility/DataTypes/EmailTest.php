<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Compatibility\DataTypes;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\DataTypes\Email;
use DefectiveCode\QrCode\Tests\Compatibility\CompatibilityTestCase;

#[Group('compatibility')]
class EmailTest extends CompatibilityTestCase
{
    public function testItGeneratesTheProperFormatWhenOnlyAnEmailAddressIsSupplied(): void
    {
        $email = new Email(...['foo@bar.com']);

        $properFormat = 'mailto:foo@bar.com';

        $this->assertEquals($properFormat, strval($email));
    }

    public function testItGeneratesTheProperFormatWhenAnEmailSubjectAndBodyAreSupplied(): void
    {
        $email = new Email(...['foo@bar.com', 'foo', 'bar']);

        $properFormat = 'mailto:foo@bar.com?subject=foo&body=bar';

        $this->assertEquals($properFormat, strval($email));
    }

    public function testItGeneratesTheProperFormatWhenAnEmailAndSubjectAreSupplied(): void
    {
        $email = new Email(...['foo@bar.com', 'foo']);

        $properFormat = 'mailto:foo@bar.com?subject=foo';

        $this->assertEquals($properFormat, strval($email));
    }

    public function testItGeneratesTheProperFormatWhenOnlyASubjectIsProvided(): void
    {
        $email = new Email(...[null, 'foo']);

        $properFormat = 'mailto:?subject=foo';

        $this->assertEquals($properFormat, strval($email));
    }

    public function testItThrowsAnExceptionWhenAnInvalidEmailIsGiven(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Email(...['foo']);
    }
}
