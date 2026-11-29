<?php

declare(strict_types=1);

/** @var array{REQUEST_URI: string, HTTP_HOST: string} $server */
$server = $_SERVER;

match (parse_url($server['REQUEST_URI'], PHP_URL_PATH)) {
    '/host' => print $server['HTTP_HOST'],
    '/redirect' => header('Location: /host', true, 302),
    '/large' => print str_repeat('x', 16 * 1024 * 1024 + 1),
    '/slow' => sleep(2),
    '/drip' => array_map(static function (): void {
        echo 'x';
        flush();
        usleep(100_000);
    }, range(1, 10)),
    default => http_response_code(404),
};
