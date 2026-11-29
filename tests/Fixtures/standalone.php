<?php

declare(strict_types=1);

use Composer\Autoload\ClassLoader;
use Illuminate\Support\HtmlString;
use DefectiveCode\QrCode\Generator;

/** @var ClassLoader $composer */
$composer = require dirname(__DIR__, 2).'/vendor/autoload.php';
/** @var ArrayObject<int, string> $loaded */
$loaded = new ArrayObject;

$composer->unregister();

spl_autoload_register(function (string $class) use ($composer, $loaded): void {
    if ($class === HtmlString::class) {
        return;
    }

    $loaded->append($class);
    $composer->loadClass($class);
});

$output = (new Generator)->generate('x');

echo json_encode([
    'type' => get_debug_type($output),
    'laravel' => array_values(array_filter($loaded->getArrayCopy(), fn (string $class) => str_contains($class, '\\Laravel\\') || str_contains($class, '\\Facades\\'))),
]);
