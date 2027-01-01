<?php

namespace Modules\Invoicing\Services\Billing;

/** Tính tiền tạm cho MF-01, thay bằng Services/Money khi C làm xong. Chỉ nhận số không âm. */
final class Money
{
    public static function round(string $value): string
    {
        return bcadd($value, '0.005', 2); // half-up, 2 chữ số
    }

    public static function line(string $quantity, string $unitPrice): string
    {
        return self::round(bcmul($quantity, $unitPrice, 5));
    }

    public static function tax(string $base, int $rateBps): string
    {
        return self::round(bcdiv(bcmul($base, (string) $rateBps, 2), '10000', 6));
    }
}
