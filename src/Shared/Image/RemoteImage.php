<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Image;

use CurlHandle;
use DefectiveCode\QrCode\Exceptions\InvalidImage;

class RemoteImage
{
    protected const float TIMEOUT = 5.0;

    protected const array EMBEDDING = [
        "\0\0\0\0\0\0\0\0\0\0\0\0",
        "\0\0\0\0\0\0\0\0\0\0\xff\xff",
        "\0\0\0\0\0\0\0\0\xff\xff\0\0",
        "\0\x64\xff\x9b\0\0\0\0\0\0\0\0",
    ];

    public static function fetch(string $url): string
    {
        $parts = parse_url($url) ?: [];
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = trim($parts['host'] ?? '', '[]');
        $addresses = in_array($scheme, ['http', 'https'], true) && $host !== '' ? static::resolve($host) : [];

        if ($addresses === [] || ! collect($addresses)->every(fn (string $address) => static::allowed($address))) {
            throw InvalidImage::remote($url);
        }

        $handle = curl_init($url) ?: throw InvalidImage::remote($url);
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROXY => '',
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_CONNECT_TO => ['::'.(filter_var($addresses[0], FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false ? "[{$addresses[0]}]" : $addresses[0]).':'],
            CURLOPT_TIMEOUT_MS => (int) (static::TIMEOUT * 1000),
            CURLOPT_NOPROGRESS => false,
            CURLOPT_XFERINFOFUNCTION => fn (CurlHandle $handle, int $total, int $received) => (int) ($received > Bitmap::BYTES),
        ]);
        $bytes = curl_exec($handle);
        $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);

        return ! is_string($bytes) || strlen($bytes) > Bitmap::BYTES || $status < 200 || $status > 299 ? throw InvalidImage::remote($url) : $bytes;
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
        $packed = (string) inet_pton($address);
        $embedded = strlen($packed) === 16 && in_array(substr($packed, 0, 12), static::EMBEDDING, true) ? (string) inet_ntop(substr($packed, 12)) : null;

        return match (true) {
            str_starts_with($packed, "\0\x64\xff\x9b\0\x01") => false,
            $embedded !== null => static::allowed($embedded),
            default => filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) !== false,
        };
    }
}
