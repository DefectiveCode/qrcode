<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Image;

use DefectiveCode\QrCode\Shared\Rescue;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpFoundation\IpUtils;
use DefectiveCode\QrCode\Exceptions\InvalidImage;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Component\HttpClient\NoPrivateNetworkHttpClient;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;

class RemoteImage
{
    protected const float TIMEOUT = 5.0;

    public static function fetch(string $url): string
    {
        if (! static::installed()) {
            throw InvalidImage::client();
        }

        return Rescue::from(ExceptionInterface::class, fn () => (new NoPrivateNetworkHttpClient(static::transport()))->request('GET', $url, [
            'headers' => ['Accept-Encoding' => 'identity'],
            'timeout' => static::TIMEOUT,
            'max_duration' => static::TIMEOUT,
            'no_proxy' => '*',
            'on_progress' => fn (int $received) => $received > Engine::BYTES ? throw InvalidImage::remote($url) : null,
        ])->getContent(), fn () => throw InvalidImage::remote($url));
    }

    protected static function installed(): bool
    {
        return class_exists(NoPrivateNetworkHttpClient::class) && class_exists(IpUtils::class);
    }

    protected static function transport(): HttpClientInterface
    {
        return HttpClient::create();
    }
}
