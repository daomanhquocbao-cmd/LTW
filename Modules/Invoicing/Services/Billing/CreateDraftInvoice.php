<?php

namespace Modules\Invoicing\Services\Billing;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Invoicing\Models\Invoice;
use Modules\Invoicing\Models\InvoiceStatus;
use Modules\Invoicing\Models\InvoiceSource;
use Modules\Invoicing\Services\Money\MoneyService;

final class CreateDraftInvoice
{
    public function policy(): array
    {
        // Provider của module do vai A quản lý nên đọc thẳng file khi config chưa được nạp.
        $c = config('invoicing_billing') ?? require __DIR__.'/../../Config/billing.php';
        $rate = filter_var($c['tax_rate_bps'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 10000]]);
        if (! in_array($c['policy'], ['ordered', 'delivered'], true) || $rate === false || $c['rounding'] !== 'half_up') {
            $this->fail('policy', 'Chưa cấu hình chính sách lập hóa đơn trong .env (INVOICING_*). Liên hệ quản trị.');
        }

        return [$c['policy'], $rate];
    }

    /** Số lượng còn được lập của một dòng nguồn. */
    public function remaining(InvoiceSource $s, string $policy): string
    {
        $eligible = $policy === 'delivered' ? $s->quantity_delivered : $s->quantity_ordered;
        $left = bcsub((string) $eligible, (string) $s->quantity_invoiced, 3);

        return bccomp($left, '0', 3) > 0 ? $left : '0.000';
    }

    /** @param array<int|string, ?string> $quantities [source_id => số lượng] */
    public function handle(User $user, string $key, array $quantities): Invoice
    {
        [$policy, $rate] = $this->policy();
        $existing = fn () => Invoice::where('created_by', $user->id)->where('idempotency_key', $key)->first();
        if ($invoice = $existing()) {
            return $invoice;
        }

        $quantities = array_filter($quantities, fn ($q) => $q !== null && $q !== '');
        foreach ($quantities as $q) {
            if (! preg_match('/^\d{1,12}(\.\d{1,3})?$/', (string) $q)) {
                $this->fail('quantities', 'Số lượng phải là số không âm, tối đa 3 chữ số thập phân.');
            }
        }
        $quantities = array_filter($quantities, fn ($q) => bccomp((string) $q, '0', 3) > 0);
        if ($quantities === []) {
            $this->fail('quantities', 'Nhập số lượng cho ít nhất một dòng.');
        }

        try {
            return DB::transaction(function () use ($user, $key, $quantities, $policy, $rate) {
                // Ghi header trước: gửi trùng khóa sẽ bị unique chặn ngay.
                $invoice = Invoice::create([
                    'created_by' => $user->id, 'idempotency_key' => $key, 'partner_name' => '',
                    'currency' => 'XXX', 'status' => InvoiceStatus::Draft->value,
                ]);
                // Khóa dòng nguồn theo thứ tự id để hai người không lập trùng (AC-01).
                $sources = InvoiceSource::whereIn('id', array_keys($quantities))->orderBy('id')->lockForUpdate()->get();
                if ($sources->count() !== count($quantities)) {
                    $this->fail('quantities', 'Dòng nguồn không còn tồn tại. Tải lại trang.');
                }
                if ($sources->unique(fn ($s) => $s->source_type.'|'.$s->source_code)->count() > 1
                    || $sources->unique('currency')->count() > 1) {
                    $this->fail('quantities', 'Một hóa đơn chỉ lập từ một đơn nguồn và một loại tiền.');
                }

                $cfg = config('invoicing_money.money');
                $money = new MoneyService($cfg);
                $subtotal = '0.00';
                foreach ($sources as $s) {
                    $q = (string) $quantities[$s->id];
                    $left = $this->remaining($s, $policy);
                    if (bccomp($q, $left, 3) > 0) {
                        $this->fail('quantities', "{$s->description}: chỉ còn được lập {$left}.");
                    }
                    $total = $money->calculateLineAmount($q, (string) $s->unit_price, $cfg['scale']);
                    $invoice->items()->create([
                        'invoice_source_id' => $s->id, 'description' => $s->description,
                        'quantity' => $q, 'unit_price' => $s->unit_price, 'line_total' => $total,
                    ]);
                    $s->update(['quantity_invoiced' => bcadd((string) $s->quantity_invoiced, $q, 3)]);
                    $subtotal = bcadd($subtotal, $total, 2);
                }

                $tax = $money->calculateTax($subtotal, $rate, $cfg['rounding_mode'], $cfg['scale']);
                $invoice->taxes()->create(['tax_name' => 'Thuế', 'rate_bps' => $rate, 'base_amount' => $subtotal, 'tax_amount' => $tax]);

                $first = $sources->first();
                $invoice->update([
                    'partner_name' => (string) $first->partner_name,
                    'partner_tax_code' => $first->partner_tax_code,
                    'due_date' => $first->payment_term_days === null ? null : now()->addDays((int) $first->payment_term_days)->toDateString(),
                    'currency' => $first->currency,
                    'subtotal' => $subtotal, 'tax_total' => $tax, 'total' => bcadd($subtotal, $tax, 2),
                ]);

                return $invoice;
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            return $existing() ?? throw $e;
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
