<?php

namespace App\Support\Http;

/**
 * Reads a query or form value as text. A bracketed name (q[]=x) arrives as an array, and casting
 * that with (string) raises "Array to string conversion", which Laravel turns into a 500.
 */
final class Input
{
    public static function text(mixed $value, string $default = ''): string
    {
        return match (true) {
            is_string($value) => $value,
            is_int($value), is_float($value) => (string) $value,
            default => $default,
        };
    }
}
