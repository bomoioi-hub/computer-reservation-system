<?php

namespace App\Domain\Support;

/**
 * Aritmetika uang berbasis sen (integer) agar bebas galat floating point
 * tanpa bergantung pada ekstensi bcmath.
 */
final class Money
{
    public static function toCents(string|int|float|null $amount): int
    {
        return (int) round(((float) ($amount ?? 0)) * 100);
    }

    public static function fromCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    public static function add(string|int|float|null ...$amounts): string
    {
        return self::fromCents(array_sum(array_map([self::class, 'toCents'], $amounts)));
    }

    public static function sub(string|int|float|null $a, string|int|float|null $b): string
    {
        return self::fromCents(self::toCents($a) - self::toCents($b));
    }

    public static function mul(string|int|float|null $a, int|float $factor): string
    {
        return self::fromCents((int) round(self::toCents($a) * $factor));
    }

    public static function percent(string|int|float|null $a, int|float|string $percent): string
    {
        return self::mul($a, ((float) $percent) / 100);
    }

    public static function cmp(string|int|float|null $a, string|int|float|null $b): int
    {
        return self::toCents($a) <=> self::toCents($b);
    }

    public static function max0(string|int|float|null $a): string
    {
        return self::fromCents(max(0, self::toCents($a)));
    }

    public static function format(string|int|float|null $amount, string $currency = 'IDR'): string
    {
        $decimals = $currency === 'IDR' ? 0 : 2;

        return $currency.' '.number_format((float) $amount, $decimals, ',', '.');
    }
}
