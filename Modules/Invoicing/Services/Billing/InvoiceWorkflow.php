<?php

namespace Modules\Invoicing\Services\Billing;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Invoicing\Models\Invoice;
use Modules\Invoicing\Models\InvoiceSource;
use Modules\Invoicing\Models\InvoiceStatus;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Throwable;

/** MF-02. Kiểm tra quyền nằm ở route; ở đây kiểm trạng thái, phiên bản, hạn mức. */
final class InvoiceWorkflow
{
    private InvoiceProvider $provider;

    public function __construct(?InvoiceProvider $provider = null)
    {
        $this->provider = $provider ?? new LocalInvoiceProvider;
    }

    public function limit(): string
    {
        $v = (string) $this->setting('approval_limit');
        if (! preg_match('/^\d{1,16}(\.\d{1,2})?$/', $v)) {
            $this->fail('policy', 'Chưa cấu hình INVOICING_APPROVAL_LIMIT trong .env.');
        }

        return $v;
    }

    public function submit(User $user, int $id, int $version): Invoice
    {
        return $this->change($id, $version, [InvoiceStatus::Draft], function (Invoice $i) use ($user) {
            if ($i->missingFields()) {
                $this->fail('invoice', 'Còn thiếu: '.implode(', ', $i->missingFields()).'.');
            }
            $this->record($i, $user, 'submit');
            $i->status = InvoiceStatus::PendingApproval;
        });
    }

    public function reject(User $user, int $id, int $version, string $reason): Invoice
    {
        $this->requireReason($reason);

        return $this->change($id, $version, [InvoiceStatus::PendingApproval], function (Invoice $i) use ($user, $reason) {
            $this->record($i, $user, 'reject', $reason);
            $i->status = InvoiceStatus::Draft;
        });
    }

    /** Hủy trước khi phát hành, trả lại số lượng cho đơn nguồn. */
    public function cancel(User $user, int $id, int $version, string $reason): Invoice
    {
        $this->requireReason($reason);

        return $this->change($id, $version, [InvoiceStatus::Draft, InvoiceStatus::PendingApproval], function (Invoice $i) use ($user, $reason) {
            foreach ($i->items()->whereNotNull('invoice_source_id')->orderBy('invoice_source_id')->get() as $item) {
                $s = InvoiceSource::whereKey($item->invoice_source_id)->lockForUpdate()->firstOrFail();
                $s->update(['quantity_invoiced' => bcsub((string) $s->quantity_invoiced, (string) $item->quantity, 3)]);
            }
            $this->record($i, $user, 'cancel', $reason);
            $i->status = InvoiceStatus::Cancelled;
        });
    }

    /**
     * Duyệt và phát hành. Gửi lại cùng phiên bản trả đúng hóa đơn cũ (AC-02).
     * Dịch vụ ngoài lỗi: giữ "Chờ đối soát" cùng số đã cấp, phát hành lại không cấp số mới.
     */
    public function issue(User $user, int $id, int $version): Invoice
    {
        $limit = $this->limit();
        $prefix = (string) $this->setting('number_prefix');
        if (! preg_match('/^[A-Za-z0-9]{1,10}$/', $prefix)) {
            $this->fail('policy', 'Chưa cấu hình INVOICING_NUMBER_PREFIX trong .env.');
        }

        $invoice = DB::transaction(function () use ($user, $id, $version, $limit, $prefix) {
            $i = Invoice::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($i->status === InvoiceStatus::Issued
                && $i->approvals()->where('action', 'issue')->where('invoice_version', $version)->exists()) {
                return $i;
            }
            $this->expect($i, $version, [InvoiceStatus::PendingApproval, InvoiceStatus::PendingIssue]);
            if (bccomp((string) $i->total, $limit, 2) > 0) {
                $this->fail('invoice', 'Tổng tiền vượt hạn mức duyệt.');
            }
            if ($i->status === InvoiceStatus::PendingApproval) {
                $this->assignNumber($i, $prefix);
                $this->record($i, $user, 'issue');
                $i->status = InvoiceStatus::PendingIssue;
                $i->version++;
                $i->save();
            }

            return $i;
        }, 3);

        if ($invoice->status === InvoiceStatus::Issued) {
            return $invoice;
        }

        // Gọi ngoài transaction để không giữ khóa trong lúc chờ.
        try {
            $this->provider->publish($invoice, $invoice->number()->value('number'));
        } catch (Throwable $e) {
            report($e);

            return $invoice->fresh();
        }

        return DB::transaction(function () use ($id) {
            $i = Invoice::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($i->status === InvoiceStatus::PendingIssue) {
                $i->status = InvoiceStatus::Issued;
                $i->version++;
                $i->save();
                DB::table('invoice_billing_outbox')->insert([
                    'invoice_id' => $i->id, 'event' => 'invoice.issued', 'status' => 'pending',
                    'payload' => json_encode(['number' => $i->number()->value('number'), 'total' => (string) $i->total, 'currency' => $i->currency]),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            return $i;
        }, 3);
    }

    private function assignNumber(Invoice $i, string $prefix): void
    {
        $scope = $prefix.'-'.now('Asia/Ho_Chi_Minh')->year;
        DB::table('invoice_number_sequences')->insertOrIgnore(['scope' => $scope, 'created_at' => now(), 'updated_at' => now()]);
        $next = (int) DB::table('invoice_number_sequences')->where('scope', $scope)->lockForUpdate()->value('next_number');
        DB::table('invoice_number_sequences')->where('scope', $scope)->update(['next_number' => $next + 1, 'updated_at' => now()]);
        $i->number()->create(['scope' => $scope, 'number' => sprintf('%s-%06d', $scope, $next)]);
    }

    private function change(int $id, int $version, array $from, \Closure $apply): Invoice
    {
        return DB::transaction(function () use ($id, $version, $from, $apply) {
            $i = Invoice::whereKey($id)->lockForUpdate()->firstOrFail();
            $this->expect($i, $version, $from);
            $apply($i);
            $i->version++;
            $i->save();

            return $i;
        }, 3);
    }

    private function expect(Invoice $i, int $version, array $from): void
    {
        if ($i->version !== $version || ! in_array($i->status, $from, true)) {
            throw new ConflictHttpException('Hồ sơ đã đổi hoặc không còn ở trạng thái cho phép. Tải lại trang rồi thao tác lại.');
        }
    }

    private function record(Invoice $i, User $user, string $action, ?string $reason = null): void
    {
        $i->approvals()->create(['user_id' => $user->id, 'action' => $action, 'reason' => $reason, 'invoice_version' => $i->version]);
    }

    private function requireReason(string $reason): void
    {
        if (trim($reason) === '') {
            $this->fail('reason', 'Phải nhập lý do.');
        }
    }

    private function setting(string $key): mixed
    {
        return (config('invoicing_billing') ?? require __DIR__.'/../../Config/billing.php')[$key] ?? null;
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
