<?php

namespace Modules\Invoicing\Services\Sources;

use Illuminate\Support\Collection;

/** Đọc dòng nguồn: sales_order | subscription_period | timesheet. */
interface InvoiceSourceProvider
{
    public function lines(string $type, string $code): Collection;
}
