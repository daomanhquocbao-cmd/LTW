<?php

namespace Modules\Invoicing\Services\Core;

use Illuminate\Support\Facades\DB;
use Modules\Invoicing\Models\InvoiceStatus;

class InvoiceTransition
{
    public function move(int $invoiceId, int $version, InvoiceStatus $to, int $userId, ?string $reason = null): void
    {
        DB::transaction(function () use ($invoiceId, $version, $to, $userId, $reason) {
            $invoice = DB::table('invoices')->where('id', $invoiceId)->lockForUpdate()->first();
            abort_if(! $invoice, 404);
            abort_if((int) $invoice->version !== $version, 409, 'Hóa đơn đã thay đổi, hãy tải lại trang.');

            $from = InvoiceStatus::from($invoice->status);
            abort_if(! $this->allowed($from, $to), 409, 'Sai trạng thái, hãy tải lại trang.');
            $needReason = in_array($to, [InvoiceStatus::Draft, InvoiceStatus::Cancelled], true);
            abort_if($needReason && trim((string) $reason) === '', 422, 'Hãy nhập lý do.');

            DB::table('invoices')->where('id', $invoiceId)->update([
                'status' => $to->value,
                'version' => $version + 1,
                'updated_at' => now(),
            ]);

            DB::table('invoice_audit_logs')->insert([
                'subject_type' => 'invoice',
                'subject_id' => $invoiceId,
                'user_id' => $userId,
                'from_status' => $from->value,
                'to_status' => $to->value,
                'reason' => $reason,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public function allowed(InvoiceStatus $from, InvoiceStatus $to): bool
    {
        return in_array($to, match ($from) {
            InvoiceStatus::Draft => [InvoiceStatus::PendingApproval, InvoiceStatus::Cancelled],
            InvoiceStatus::PendingApproval => [InvoiceStatus::Issued, InvoiceStatus::PendingIssue, InvoiceStatus::Draft, InvoiceStatus::Cancelled],
            InvoiceStatus::PendingIssue => [InvoiceStatus::Issued],
            InvoiceStatus::Issued => [InvoiceStatus::PartiallyPaid, InvoiceStatus::Paid],
            InvoiceStatus::PartiallyPaid => [InvoiceStatus::Paid],
            default => [],
        }, true);
    }
}
