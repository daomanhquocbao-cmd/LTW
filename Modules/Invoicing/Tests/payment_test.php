<?php

declare(strict_types=1);

// Cần migrate trước. Dữ liệu test được rollback.
require __DIR__.'/../../../vendor/autoload.php';
$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Modules\Invoicing\Services\Payments\PaymentConflictException;
use Modules\Invoicing\Services\Payments\PaymentService;

$failed = 0;
function check(string $name, bool $ok): void
{
    global $failed;
    $failed += $ok ? 0 : 1;
    echo ($ok ? 'PASS ' : 'FAIL ').$name.PHP_EOL;
}
function throwsType(string $class, callable $fn): bool
{
    try {
        $fn();
    } catch (Throwable $e) {
        return $e instanceof $class;
    }

    return false;
}

$service = new PaymentService();
$ref = 'TEST-'.bin2hex(random_bytes(6));
$proof = ['bank_statement' => 'sao-ke-mau'];
$pay = fn (string $amount, array $evidence = ['bank_statement' => 'sao-ke-mau']) => $service->record($ref, $amount, 'VND', 'bank', $evidence, 1);
$count = fn () => DB::table('invoice_payments')->where('payment_reference', strtoupper($ref))->count();

DB::beginTransaction();
try {
    $first = $pay('150.00');
    check('tạo mới, trạng thái pending', $first['created'] && $first['payment']->status === 'pending');

    $again = $pay('150');
    $pay('150.00');
    check('gửi 3 lần chỉ có 1 bản ghi', ! $again['created'] && $again['payment']->id === $first['payment']->id && $count() === 1);

    check('trùng mã khác số tiền bị chặn', throwsType(PaymentConflictException::class, fn () => $pay('450.00')));
    check('thiếu bằng chứng bị chặn', throwsType(InvalidArgumentException::class, fn () => $pay('150.00', [])));
    check('số tiền 0 bị chặn', throwsType(InvalidArgumentException::class, fn () => $pay('0')));
} finally {
    DB::rollBack();
}

exit($failed === 0 ? 0 : 1);