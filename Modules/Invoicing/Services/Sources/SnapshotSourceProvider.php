<?php

namespace Modules\Invoicing\Services\Sources;

use Illuminate\Support\Collection;
use Modules\Invoicing\Models\InvoiceSource;

/** Đọc từ bảng bản chụp invoice_sources. Chưa nối phân hệ nguồn: pending tích hợp. */
final class SnapshotSourceProvider implements InvoiceSourceProvider
{
    public function lines(string $type, string $code): Collection
    {
        return InvoiceSource::where('source_type', $type)->where('source_code', $code)->orderBy('id')->get();
    }
}
