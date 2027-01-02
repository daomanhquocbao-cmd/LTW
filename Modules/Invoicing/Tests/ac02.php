<?php
// Chạy: docker compose --profile mysql exec -T app php Modules/Invoicing/Tests/ac02.php
require dirname(__DIR__, 3).'/vendor/autoload.php';
$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['invoicing_billing' => ['policy' => 'delivered', 'tax_rate_bps' => 1000, 'rounding' => 'half_up',
    'approval_limit' => '10000000', 'number_prefix' => 'TEST']]);

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Invoicing\Models\Invoice;
use Modules\Invoicing\Models\InvoiceSource;
use Modules\Invoicing\Models\InvoiceStatus;
use Modules\Invoicing\Services\Billing\CreateDraftInvoice;
use Modules\Invoicing\Services\Billing\InvoiceProvider;
use Modules\Invoicing\Services\Billing\InvoiceWorkflow;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

$failed = 0;
function check(bool $ok, string $label): void
{
    global $failed;
    echo ($ok ? 'PASS  ' : 'FAIL  ').$label.PHP_EOL;
    $failed += $ok ? 0 : 1;
}
function throws(Closure $fn, string $class): bool
{
    try { $fn(); } catch (Throwable $e) { return $e instanceof $class; }
    return false;
}

DB::beginTransaction();
try {
    $user = User::create(['name' => 'test', 'email' => Str::uuid().'@test.invalid', 'password' => Str::random(32)]);
    $s = InvoiceSource::create(['source_type' => 'sales_order', 'source_code' => 'T-'.Str::random(8), 'source_line' => '1',
        'description' => 'Dòng thử', 'quantity_ordered' => '10', 'quantity_delivered' => '10', 'unit_price' => '100000',
        'currency' => 'VND', 'partner_name' => 'Khách thử', 'payment_term_days' => 30]);
    $new = fn (string $q) => (new CreateDraftInvoice)->handle($user, (string) Str::uuid(), [$s->id => $q]);
    $flow = new InvoiceWorkflow;

    $a = $flow->submit($user, $new('2')->id, 1);
    check(throws(fn () => $flow->reject($user, $a->id, $a->version, ' '), ValidationException::class), 'Từ chối bắt buộc có lý do');
    $first = $flow->issue($user, $a->id, $a->version);
    $again = $flow->issue($user, $a->id, $a->version);
    check($first->status === InvoiceStatus::Issued && $again->number->number === $first->number->number
        && DB::table('invoice_numbers')->where('invoice_id', $a->id)->count() === 1, 'AC-02: gửi lại cùng phiên bản chỉ một số');
    check(DB::table('invoice_outbox')->where('subject_type', 'invoice')->where('subject_id', $a->id)->count() === 1, 'Ghi outbox đúng một lần');
    check(throws(fn () => $flow->cancel($user, $a->id, $first->version, 'thử'), ConflictHttpException::class), 'Đã phát hành thì không hủy/sửa trực tiếp');

    $broken = new InvoiceWorkflow(new class implements InvoiceProvider {
        public function publish(Invoice $invoice, string $number): void { throw new RuntimeException('dịch vụ ngoài lỗi (giả lập)'); }
    });
    $b = $flow->submit($user, $new('2')->id, 1);
    $held = $broken->issue($user, $b->id, $b->version);
    check($held->status === InvoiceStatus::PendingIssue && DB::table('invoice_outbox')->where('subject_type', 'invoice')->where('subject_id', $b->id)->count() === 0,
        'Dịch vụ ngoài lỗi: giữ Chờ đối soát');
    $number = $held->number->number;
    $done = $flow->issue($user, $b->id, $held->version);
    check($done->status === InvoiceStatus::Issued && $done->number()->value('number') === $number, 'Phát hành lại giữ nguyên số');

    $c = $new('3');
    $flow->cancel($user, $c->id, 1, 'thử hủy');
    check(bccomp((string) $s->fresh()->quantity_invoiced, '4', 3) === 0, 'Hủy trả lại số lượng nguồn');

    config(['invoicing_billing.approval_limit' => '1']);
    $d = $flow->submit($user, $new('1')->id, 1);
    check(throws(fn () => $flow->issue($user, $d->id, $d->version), ValidationException::class), 'Vượt hạn mức thì không phát hành');
} finally {
    DB::rollBack();
}
exit($failed ? 1 : 0);
