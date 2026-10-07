<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Image;

use DefectiveCode\QrCode\Exceptions\InvalidImage;

class RemoteImage
{
    protected const float TIMEOUT = 5.0;

    public static function fetch(string $url): string
    {
        $parts = parse_url($url) ?: [];
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = trim($parts['host'] ?? '', '[]');
        $addresses = in_array($scheme, ['http', 'https'], true) && $host !== '' ? static::resolve($host) : [];

        if ($addresses === [] || ! collect($addresses)->every(fn (string $address) => static::allowed($address))) {
            throw InvalidImage::remote($url);
        }

        $bytes = @file_get_contents(static::pinned($scheme, $parts, $addresses[0]), false, stream_context_create([
            'http' => ['follow_location' => 0, 'timeout' => static::TIMEOUT, 'header' => 'Host: '.$host.(isset($parts['port']) ? ":{$parts['port']}" : '')],
            'ssl' => ['peer_name' => $host],
        ]), 0, Bitmap::BYTES + 1);

        return $bytes === false || strlen($bytes) > Bitmap::BYTES || preg_match('#^HTTP/\S+ 2\d\d#', http_get_last_response_headers()[0] ?? '') !== 1 ? throw InvalidImage::remote($url) : $bytes;
    }

    /**
     * @return array<int, string>
     */
    protected static function resolve(string $host): array
    {
        return filter_var($host, FILTER_VALIDATE_IP) !== false
            ? [$host]
            : [...(gethostbynamel($host) ?: []), ...array_filter(array_column(@dns_get_record($host, DNS_AAAA) ?: [], 'ipv6'), is_string(...))];
    }

    protected static function allowed(string $address): bool
    {
        return filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) !== false;
    }

    /**
     * @param  array{host?: string, port?: int, path?: string, query?: string}  $parts
     */
    protected static function pinned(string $scheme, array $parts, string $address): string
    {
        $host = filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false ? "[{$address}]" : $address;

        return "{$scheme}://{$host}".(isset($parts['port']) ? ":{$parts['port']}" : '').($parts['path'] ?? '/').(isset($parts['query']) ? "?{$parts['query']}" : '');
    }
}
