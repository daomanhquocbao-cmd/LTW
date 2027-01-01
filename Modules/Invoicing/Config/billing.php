<?php

// Chính sách chưa được xác nhận (G0): không đặt mặc định, khai báo trong .env.
return [
    'policy' => env('INVOICING_BILLING_POLICY'),          // ordered | delivered
    'tax_rate_bps' => env('INVOICING_TAX_RATE_BPS'),      // 1000 = 10%
    'rounding' => env('INVOICING_ROUNDING'),              // half_up
    'approval_limit' => env('INVOICING_APPROVAL_LIMIT'),  // tổng tối đa một lần duyệt
    'number_prefix' => env('INVOICING_NUMBER_PREFIX'),    // số = PREFIX-năm-000001
];
