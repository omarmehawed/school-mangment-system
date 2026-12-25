<?php

declare(strict_types=1);

namespace App\Modules\Finance\Support;

final class MoneyMath
{
    private const int SCALE = 2;

    /**
     * Normalizes any numeric string/int to a canonical DECIMAL(12,2) string.
     *
     * @return numeric-string
     */
    public static function normalize(string|int $amount): string
    {
        $raw = trim((string) $amount);
        if ($raw === '' || ! is_numeric($raw)) {
            throw new \InvalidArgumentException("Invalid monetary amount: {$raw}");
        }

        return bcadd($raw, '0', self::SCALE);
    }

    public static function add(string|int $left, string|int $right): string
    {
        return bcadd(self::normalize($left), self::normalize($right), self::SCALE);
    }

    public static function sub(string|int $left, string|int $right): string
    {
        return bcsub(self::normalize($left), self::normalize($right), self::SCALE);
    }

    public static function mul(string|int $left, string|int $right): string
    {
        return bcmul(self::normalize($left), self::normalize($right), self::SCALE);
    }

    public static function div(string|int $left, string|int $right): string
    {
        $divisor = self::normalize($right);
        if (bccomp($divisor, '0.00', self::SCALE) === 0) {
            throw new \InvalidArgumentException('Division by zero in MoneyMath.');
        }

        return bcdiv(self::normalize($left), $divisor, self::SCALE);
    }

    public static function cmp(string|int $left, string|int $right): int
    {
        return bccomp(self::normalize($left), self::normalize($right), self::SCALE);
    }

    public static function isZero(string|int $amount): bool
    {
        return self::cmp($amount, '0.00') === 0;
    }

    public static function isPositive(string|int $amount): bool
    {
        return self::cmp($amount, '0.00') > 0;
    }

    public static function isNegative(string|int $amount): bool
    {
        return self::cmp($amount, '0.00') < 0;
    }

    public static function min(string|int $left, string|int $right): string
    {
        $a = self::normalize($left);
        $b = self::normalize($right);

        return bccomp($a, $b, self::SCALE) <= 0 ? $a : $b;
    }

    public static function max(string|int $left, string|int $right): string
    {
        $a = self::normalize($left);
        $b = self::normalize($right);

        return bccomp($a, $b, self::SCALE) >= 0 ? $a : $b;
    }

    public static function percent(string|int $amount, string|int $percentage): string
    {
        $product = bcmul(self::normalize($amount), self::normalize($percentage), 4);

        return bcdiv($product, '100', self::SCALE);
    }
}
