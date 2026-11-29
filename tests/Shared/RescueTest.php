<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Shared;

use Throwable;
use RuntimeException;
use InvalidArgumentException;
use DefectiveCode\QrCode\Shared\Rescue;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Exceptions\InvalidData;
use DefectiveCode\QrCode\Exceptions\InvalidLogo;

class RescueTest extends TestCase
{
    public function testItReturnsTheAttemptWithoutCallingTheFallback(): void
    {
        $this->assertSame('value', Rescue::from(InvalidLogo::class, fn () => 'value', fn () => $this->fail('The fallback ran.')));
    }

    public function testItFallsBackWhenTheAttemptThrowsASubclassOfTheNamedException(): void
    {
        $this->assertSame('fallback', Rescue::from(InvalidArgumentException::class, fn () => throw InvalidLogo::svg(), 'fallback'));
    }

    public function testItFallsBackWhenTheAttemptThrowsAnyListedException(): void
    {
        $this->assertSame('fallback', Rescue::from([InvalidData::class, InvalidLogo::class], fn () => throw InvalidLogo::svg(), 'fallback'));
    }

    public function testItPassesTheThrownExceptionToAFallbackClosure(): void
    {
        $this->assertSame(InvalidLogo::svg()->getMessage(), Rescue::from(InvalidLogo::class, fn () => throw InvalidLogo::svg(), fn (Throwable $error) => $error->getMessage()));
    }

    public function testItRethrowsAnExceptionThatIsNotListed(): void
    {
        $exception = new RuntimeException('Not listed.');

        $this->assertSame($exception, Rescue::from(RuntimeException::class, fn () => Rescue::from([InvalidData::class, InvalidLogo::class], fn () => throw $exception, 'fallback'), fn (Throwable $thrown) => $thrown));
    }
}
