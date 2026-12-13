<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes;

use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\DataTypes\OneTimePassword;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;

class OneTimePasswordTest extends TestCase
{
    /**
     * @see https://github.com/google/google-authenticator/wiki/Key-Uri-Format
     */
    public function testItWritesAndReadsTheKeyUriExamples(): void
    {
        $totp = OneTimePassword::totp('JBSWY3DPEHPK3PXP', 'alice@google.com')->issuer('Example');

        $this->assertSame('otpauth://totp/Example:alice@google.com?secret=JBSWY3DPEHPK3PXP&issuer=Example', (string) $totp);
        $this->assertEquals($totp, OneTimePassword::parse((string) $totp));
        $this->assertEquals(
            new OneTimePassword('HXDMVJECJJWSRB3HWIZR4IFUGFTMXBOZ', 'john.doe@email.com', 'ACME Co'),
            OneTimePassword::parse('otpauth://totp/ACME%20Co:john.doe@email.com?secret=HXDMVJECJJWSRB3HWIZR4IFUGFTMXBOZ&issuer=ACME%20Co&algorithm=SHA1&digits=6&period=30'),
        );
        $this->assertEquals(new OneTimePassword('JBSWY3DPEHPK3PXP', 'ada', algorithm: 'SHA256'), OneTimePassword::parse('otpauth://totp/ada?secret=jbswy3dpehpk3pxp&algorithm=sha256'));
        $this->assertEquals(new OneTimePassword('JBSWY3DPEHPK3PXP', 'alice@bigco.com', 'Big Corporation'), OneTimePassword::parse('otpauth://totp/Big%20Corporation%3A%20alice%40bigco.com?secret=JBSWY3DPEHPK3PXP'));
    }

    public function testItWritesNonDefaultsAndTheHotpCounter(): void
    {
        $hotp = OneTimePassword::hotp('JBSWY3DPEHPK3PXP', 'ada', 0)->algorithm('SHA256')->digits(8);
        $totp = OneTimePassword::totp('JBSWY3DPEHPK3PXP', 'ada')->period(60);

        $this->assertSame('otpauth://hotp/ada?secret=JBSWY3DPEHPK3PXP&algorithm=SHA256&digits=8&counter=0', (string) $hotp);
        $this->assertSame('otpauth://totp/ada?secret=JBSWY3DPEHPK3PXP&period=60', (string) $totp);
        $this->assertEquals($hotp, OneTimePassword::parse((string) $hotp));
        $this->assertEquals($totp, OneTimePassword::parse((string) $totp));
        $this->assertNull(OneTimePassword::parse('otpauth://hotp/ada?secret=JBSWY3DPEHPK3PXP'));
    }

    public function testItRejectsUndecodableSecretsConflictingIssuersAndMalformedNumbers(): void
    {
        $this->assertSame('otpauth://totp/ada?secret=MFRGG', (string) OneTimePassword::totp('MFRGG===', 'ada'));
        $this->assertThrows(fn () => OneTimePassword::totp('MFR', 'ada'), InvalidPayload::class);
        $this->assertThrows(fn () => OneTimePassword::totp('MFRGG=', 'ada'), InvalidPayload::class);
        $this->assertThrows(fn () => OneTimePassword::hotp('JBSWY3DPEHPK3PXP', 'ada', -1), InvalidPayload::class, 'counter must not be negative');
        $this->assertNull(OneTimePassword::parse('otpauth://totp/Other:ada?secret=JBSWY3DPEHPK3PXP&issuer=Example'));
        $this->assertNull(OneTimePassword::parse('otpauth://totp/ada?secret=JBSWY3DPEHPK3PXP&period=abc'));
        $this->assertNull(OneTimePassword::parse('otpauth://totp/ada?secret=JBSWY3DPEHPK3PXP&digits='));
    }

    public function testItRejectsAnInvalidSecretDigitsAlgorithmOrLabel(): void
    {
        $this->assertNull(OneTimePassword::parse('otpauth://totp/ada?secret=JBSWY3DPEHPK3PX1'));
        $this->assertNull(OneTimePassword::parse('otpauth://totp/ada?secret=JBSWY3DPEHPK3PX8'));
        $this->assertNull(OneTimePassword::parse('otpauth://totp/ada?secret=JBSWY3DPEHPK3PXP&digits=7'));
        $this->assertNull(OneTimePassword::parse('otpauth://totp/ada?secret=JBSWY3DPEHPK3PXP&algorithm=MD5'));
        $this->assertThrows(fn () => OneTimePassword::totp('JBSWY3DPEHPK3PXP', 'ada')->digits(7), InvalidPayload::class, 'The one-time password must have 6 or 8 digits (7).');
        $this->assertThrows(fn () => OneTimePassword::totp('JBSWY3DPEHPK3PXP', 'ada')->algorithm('MD5'), InvalidPayload::class, 'The one-time password algorithm must be SHA1, SHA256 or SHA512 (MD5).');

        $this->expectException(InvalidPayload::class);
        $this->expectExceptionMessage('The one-time password issuer and account must not contain a colon.');

        OneTimePassword::totp('JBSWY3DPEHPK3PXP', 'ada')->issuer('A:B');
    }
}
