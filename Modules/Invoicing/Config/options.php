<?php

return [
    'money' => [
        // Chưa xác nhận ở G0: đổi qua cấu hình sau khi chốt với Leader
        'scale' => 2,
        'rounding_mode' => 'half_up', // half_up | half_even | down
        'tax_rounding_level' => 'total', // line | total, đã chốt với An
        'default_tax_rate_bps' => null, // basis points, chưa xác nhận
        'allow_overpayment_credit' => null, // chưa xác nhận
    ],
];