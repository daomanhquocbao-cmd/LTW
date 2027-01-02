<?php
// Chạy: docker compose --profile mysql exec -T app php Modules/Invoicing/Tests/mf01.php
// Dữ liệu thử nằm trong transaction và được rollback.
require dirname(__DIR__, 3).'/vendor/autoload.php';
$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['invoicing_billing' => ['policy' => 'delivered', 'tax_rate_bps' => 1000, 'rounding' => 'half_up']]);

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Invoicing\Models\Invoice;
use Modules\Invoicing\Models\InvoiceSource;
use Modules\Invoicing\Services\Billing\CreateDraftInvoice;

$failed = 0;
function check(bool $ok, string $label): void
{
    global $failed;
    echo ($ok ? 'PASS  ' : 'FAIL  ').$label.PHP_EOL;
    $failed += $ok ? 0 : 1;
}
function rejected(Closure $fn): bool
{
    try { $fn(); } catch (ValidationException) { return true; }
    return false;
}

DB::beginTransaction();
try {
    $user = fn () => User::create(['name' => 'test', 'email' => Str::uuid().'@test.invalid', 'password' => Str::random(32)]);
    [$a, $b] = [$user(), $user()];
    $s = InvoiceSource::create(['source_type' => 'sales_order', 'source_code' => 'T-'.Str::random(8), 'source_line' => '1',
        'description' => 'Dòng thử', 'quantity_ordered' => '10', 'quantity_delivered' => '6', 'unit_price' => '100000', 'currency' => 'VND']);
    $svc = new CreateDraftInvoice();

    check(rejected(fn () => $svc->handle($a, (string) Str::uuid(), [$s->id => '7'])), 'Giao 6/10: không lập được 7');
    check(bccomp((string) $s->fresh()->quantity_invoiced, '0', 3) === 0 && Invoice::where('created_by', $a->id)->count() === 0, 'Lỗi thì không để lại dữ liệu');

    $key = (string) Str::uuid();
    $first = $svc->handle($a, $key, [$s->id => '6']);
    check($first->subtotal == 600000 && $first->tax_total == 60000 && $first->total == 660000, 'Máy chủ tính 600000 + 10% = 660000');
    check($svc->handle($a, $key, [$s->id => '6'])->id === $first->id && Invoice::where('created_by', $a->id)->count() === 1, 'Gửi lại cùng khóa không tạo trùng');
    check(rejected(fn () => $svc->handle($b, (string) Str::uuid(), [$s->id => '1'])), 'Người thứ hai không lập trùng phần đã lập');
    check($first->missingFields() === ['Khách hàng', 'Hạn trả'], 'Thiếu thông tin: giữ nháp và chỉ rõ trường thiếu');
} finally {
    DB::rollBack();
}
exit($failed ? 1 : 0);
