<?php

$root = dirname(__DIR__, 3);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Invoicing\Models\InvoiceStatus;
use Modules\Invoicing\Services\Core\{Idempotency, InvoiceTransition, Outbox};
use Modules\Invoicing\Services\Sources\InvoiceSourceProvider;

function check(string $name, bool $ok): void
{
    echo ($ok ? 'PASS ' : 'FAIL ').$name."\n";
    if (! $ok) {
        DB::rollBack();
        exit(1);
    }
}

function throws(Closure $f): bool
{
    try {
        $f();
    } catch (Symfony\Component\HttpKernel\Exception\HttpException) {
        return true;
    }

    return false;
}

DB::beginTransaction();
$user = (int) (DB::table('users')->value('id') ?? DB::table('users')->insertGetId([
    'name' => 'Core test', 'email' => 'core-test@erp.test', 'password' => 'x',
]));

$count = 0;
$work = function () use (&$count) { return ['n' => ++$count]; };
$idem = new Idempotency();
$a = $idem->run($user, 'test', 'k1', ['x' => 1], $work);
$b = $idem->run($user, 'test', 'k1', ['x' => 1], $work);
check('gui lai khong lam 2 lan', $a === $b && $count === 1);
check('cung khoa khac du lieu bi chan', throws(fn () => $idem->run($user, 'test', 'k1', ['x' => 2], $work)));

$id = DB::table('invoices')->insertGetId([
    'created_by' => $user, 'idempotency_key' => (string) Str::uuid(),
    'partner_name' => 'Test', 'currency' => 'VND',
]);
$t = new InvoiceTransition();
$t->move($id, 1, InvoiceStatus::PendingApproval, $user);
check('doi trang thai tang version', DB::table('invoices')->where('id', $id)->value('version') == 2);
check('version cu bi chan', throws(fn () => $t->move($id, 1, InvoiceStatus::Issued, $user)));
check('nhay sai trang thai bi chan', throws(fn () => $t->move($id, 2, InvoiceStatus::Paid, $user)));

$out = new Outbox();
$out->add('invoice.issued', 'invoice', $id, 'test-'.$id, []);
$out->add('invoice.issued', 'invoice', $id, 'test-'.$id, []);
check('outbox khong trung, dang cho', DB::table('invoice_outbox')->where('dedupe_key', 'test-'.$id)->where('status', 'pending')->count() === 1);

DB::table('invoice_sources')->insert([
    'source_type' => 'timesheet', 'source_code' => 'T-CHECK', 'source_line' => '1', 'description' => 'Gio cong',
    'quantity_ordered' => 8, 'quantity_delivered' => 8, 'unit_price' => 100, 'currency' => 'VND',
]);
check('adapter doc duoc nguon', count(app(InvoiceSourceProvider::class)->lines('timesheet', 'T-CHECK')) === 1);
check('nap duoc cau hinh billing', config('invoicing_billing') !== null);

DB::rollBack();
