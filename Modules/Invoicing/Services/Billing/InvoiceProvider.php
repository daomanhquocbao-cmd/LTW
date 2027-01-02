<?php

namespace Modules\Invoicing\Services\Billing;

use Modules\Invoicing\Models\Invoice;

/** Dịch vụ ngoài khi phát hành. Ném ngoại lệ nếu chưa được xác nhận. */
interface InvoiceProvider
{
    public function publish(Invoice $invoice, string $number): void;
}
