<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Config;

class Modules
{
    public const array BUILT_IN = [
        'square' => SquareModule::class,
        'dot' => DotModule::class,
        'round' => RoundedModule::class,
        'rounded' => RoundedModule::class,
        'leaf' => LeafModule::class,
        'classy' => ClassyModule::class,
        'classy-rounded' => ClassyRoundedModule::class,
        'bars' => BarsModule::class,
        'connected-dots' => ConnectedDotsModule::class,
        'diamond' => DiamondModule::class,
        'gapped-square' => GappedSquareModule::class,
        'heart' => HeartModule::class,
        'hexagon' => HexagonModule::class,
        'plus' => PlusModule::class,
        'squircle' => SquircleModule::class,
        'star' => StarModule::class,
        'triangle' => TriangleModule::class,
        'varied-dots' => VariedDotsModule::class,
    ];

    /**
     * @param  class-string<ModuleShape>|ModuleShape  $shape
     */
    public static function register(string $name, string|ModuleShape $shape): void
    {
        Config::use(Config::current()->with(modules: [...Config::current()->modules, strtolower($name) => $shape]));
    }

    /**
     * @return class-string<ModuleShape>|ModuleShape|null
     */
    public static function named(string $name): string|ModuleShape|null
    {
        return Config::current()->modules[strtolower($name)] ?? null;
    }
}
