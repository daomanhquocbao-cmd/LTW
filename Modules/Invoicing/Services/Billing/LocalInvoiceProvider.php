<?php

namespace Modules\Invoicing\Services\Billing;

use Modules\Invoicing\Models\Invoice;

/** Chưa tích hợp hóa đơn điện tử: phát hành nội bộ, không gửi ra ngoài. */
final class LocalInvoiceProvider implements InvoiceProvider
{
    public function publish(Invoice $invoice, string $number): void {}
}
