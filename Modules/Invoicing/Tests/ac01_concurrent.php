<?php
// Hai tiến trình chạy cùng lúc. Chỉ có ý nghĩa trên MySQL/MariaDB; tự xóa dữ liệu thử.
// Chạy: docker compose --profile mysql exec -T app php Modules/Invoicing/Tests/ac01_concurrent.php
require dirname(__DIR__, 3).'/vendor/autoload.php';
$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['invoicing_billing' => ['policy' => 'delivered', 'tax_rate_bps' => 1000, 'rounding' => 'half_up',
    'approval_limit' => '10000000', 'number_prefix' => 'TEST']]);

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Invoicing\Models\Invoice;
use Modules\Invoicing\Models\InvoiceSource;
use Modules\Invoicing\Services\Billing\CreateDraftInvoice;

if (($argv[1] ?? '') === 'worker') {
    [, , $userId, $sourceId, $startAt] = $argv;
    time_sleep_until((float) $startAt);
    try {
        (new CreateDraftInvoice)->handle(User::findOrFail($userId), (string) Str::uuid(), [$sourceId => '6']);
        echo 'OK';
    } catch (Illuminate\Validation\ValidationException) {
        echo 'REJECTED';
    }
    exit;
}

$users = collect([1, 2])->map(fn () => User::create(['name' => 'test', 'email' => Str::uuid().'@test.invalid', 'password' => Str::random(32)]));
$s = InvoiceSource::create(['source_type' => 'sales_order', 'source_code' => 'T-'.Str::random(8), 'source_line' => '1',
    'description' => 'Dòng thử', 'quantity_ordered' => '10', 'quantity_delivered' => '6', 'unit_price' => '100000', 'currency' => 'VND']);
try {
    $startAt = microtime(true) + 3;
    $procs = $users->map(function ($u) use ($s, $startAt) {
        $p = proc_open([PHP_BINARY, __FILE__, 'worker', $u->id, $s->id, (string) $startAt], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        return [$p, $pipes];
    });
    $out = $procs->map(function ($x) {
        [$p, $pipes] = $x;
        $text = stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);
        proc_close($p);
        return trim($text);
    })->sort()->values()->all();
    $invoiced = (string) $s->fresh()->quantity_invoiced;
    $ok = $out === ['OK', 'REJECTED'] && bccomp($invoiced, '6', 3) === 0;
    echo ($ok ? 'PASS  ' : 'FAIL  ').'AC-01: hai người lập cùng lúc, chỉ một người được ('.implode(', ', $out).'; đã lập '.$invoiced.')'.PHP_EOL;
} finally {
    $ids = Invoice::whereIn('created_by', $users->pluck('id'))->pluck('id');
    DB::table('invoice_items')->whereIn('invoice_id', $ids)->delete();
    DB::table('invoice_taxes')->whereIn('invoice_id', $ids)->delete();
    DB::table('invoices')->whereIn('id', $ids)->delete();
    $s->delete();
    User::whereIn('id', $users->pluck('id'))->delete();
}
exit($ok ? 0 : 1);
