<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared;

use Closure;
use Throwable;

class Rescue
{
    /**
     * @template TValue
     * @template TFallback
     *
     * @param  class-string<Throwable>|list<class-string<Throwable>>  $exception
     * @param  Closure(): TValue  $attempt
     * @param  TFallback|Closure(Throwable): TFallback  $fallback
     * @return TValue|TFallback
     */
    public static function from(string|array $exception, Closure $attempt, mixed $fallback = null): mixed
    {
        try {
            return $attempt();
        } catch (Throwable $thrown) {
            if (! array_any((array) $exception, fn (string $class) => $thrown instanceof $class)) {
                throw $thrown;
            }

            return $fallback instanceof Closure ? $fallback($thrown) : $fallback;
        }
    }
}
