<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes;

use DefectiveCode\QrCode\DataTypes\Url;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;

class UrlTest extends TestCase
{
    public function testItAppendsAPercentEncodedQuery(): void
    {
        $this->assertSame('https://example.com/a?q=a%20b', (string) new Url('https://example.com/a', ['q' => 'a b']));
        $this->assertSame('https://example.com/a?x=1&q=a%20b', (string) Url::to('https://example.com/a?x=1')->query(['q' => 'a b']));
        $this->assertSame('http://example.com', (string) Url::to('http://example.com'));
        $this->assertSame('https://x.test/a?q=1#frag', (string) Url::to('https://x.test/a#frag')->query(['q' => 1]));
    }

    public function testItParsesTheBareUrlAndItsPrefixedForms(): void
    {
        $url = new Url('https://example.com/a', ['q' => 'a b']);

        $this->assertEquals(new Url('https://example.com/a?q=a%20b'), Url::parse((string) $url));
        $this->assertEquals(new Url('https://example.com'), Url::parse('URL:https://example.com'));
        $this->assertEquals(new Url('https://example.com'), Url::parse('uri:https://example.com'));
        $this->assertEquals(new Url('https://example.com'), Url::parse('URLTO:Example:https://example.com'));
        $this->assertEquals(new Url('https://example.com/a;b'), Url::parse('MEBKM:TITLE:Example;URL:https\://example.com/a\;b;;'));
        $this->assertNull(Url::parse('javascript:alert(1)'));
        $this->assertNull(Url::parse('upi://pay?pa=x'));
    }

    public function testItAcceptsInternationalisedHostsAndPathsAndUnderscores(): void
    {
        collect(['https://example.com/über', 'https://bücher.example/', 'https://my_host.example.com'])
            ->each(fn (string $url) => $this->assertSame($url, (string) Url::parse($url)));

        $this->assertNull(Url::parse("https://example.com/a\u{00A0}b"));
        $this->assertNull(Url::parse('https://exa mple.com'));
    }

    public function testItRejectsANonHttpScheme(): void
    {
        $this->expectException(InvalidPayload::class);
        $this->expectExceptionMessage('The URL "ftp://x" must be a valid http or https URL.');

        Url::to('ftp://x');
    }
}
