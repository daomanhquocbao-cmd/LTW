<?php

namespace Modules\AI\Services\Inv_Prediction;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/** Lưu mốc T0 và quy tắc đọc thời gian dùng chung. */
class Inv_CutoffConfig
{
    public const FORMAT = 'Y-m-d H:i:s';
    public const TIMEZONE = 'Asia/Ho_Chi_Minh';

    /** Các trường chỉ biết được sau khi đã thanh toán: không bao giờ được làm feature. */
    public const FORBIDDEN_FEATURES = [
        'paid_at', 'payment_date', 'clear_date', 'actual_payment_date',
        'actual_payment_delay_days', 'days_late', 'actual_payment_status',
        'actual_payment_amount', 'isopen', 'payment_label', 'label',
    ];

    public readonly DateTimeImmutable $t0;

    public function __construct(string $t0)
    {
        $this->t0 = self::parse($t0)
            ?? throw new InvalidArgumentException("T0 phải có dạng Y-m-d H:i:s, nhận được: $t0");
    }

    /** Trả về null nếu thiếu hoặc sai định dạng. */
    public static function parse(mixed $value): ?DateTimeImmutable
    {
        if (!is_string($value)) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!' . self::FORMAT, $value, new DateTimeZone(self::TIMEZONE));

        // So lại chuỗi để loại ngày không tồn tại như 2026-02-30.
        return $date && $date->format(self::FORMAT) === $value ? $date : null;
    }
}
