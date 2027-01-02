<?php

// Chạy:
// docker compose --profile mysql exec -T -e DB_DATABASE=erp_core_test app php Modules/Invoicing/Tests/mf03.php
//
// Database test dùng transaction và rollback.
// File upload dùng thư mục tạm riêng, được dọn sau khi test.

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Invoicing\Services\VendorBills\Intake\VendorBillIntakeService;
use Modules\Invoicing\Services\VendorBills\Intake\VendorBillAttachmentService;

require dirname(__DIR__, 3).'/vendor/autoload.php';

$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Chỉ cho phép chạy trên database test.
config(['database.connections.mysql.database' => 'erp_core_test']);

DB::purge('mysql');

$actualDatabase = DB::connection('mysql')
    ->selectOne('SELECT DATABASE() AS db_name')
    ->db_name;

if ($actualDatabase !== 'erp_core_test') {
    throw new RuntimeException(
        'MF03 test stopped: expected erp_core_test, got '.$actualDatabase
    );
}

echo 'Database: '.$actualDatabase.PHP_EOL;

$failed = 0;
$tempFiles = [];

$storageRoot = sys_get_temp_dir()
    .'/mf03-test-'.Str::uuid();

config([
    'filesystems.disks.mf03_test' => [
        'driver' => 'local',
        'root' => $storageRoot,
        'throw' => true,
    ],
]);

function check(bool $ok, string $label): void
{
    global $failed;

    echo ($ok ? 'PASS  ' : 'FAIL  ').$label.PHP_EOL;

    $failed += $ok ? 0 : 1;
}

function rejected(Closure $fn): bool
{
    try {
        $fn();
    } catch (ValidationException) {
        return true;
    }

    return false;
}

function makeUpload(
    string $name,
    string $contents,
    string $mime
): UploadedFile {
    global $tempFiles;

    $path = tempnam(sys_get_temp_dir(), 'mf03_');

    if ($path === false) {
        throw new RuntimeException('Cannot create temporary file.');
    }

    file_put_contents($path, $contents);
    $tempFiles[] = $path;

    return new UploadedFile(
        $path,
        $name,
        $mime,
        UPLOAD_ERR_OK,
        true
    );
}

DB::beginTransaction();

try {
    // Tạo user thử nghiệm trong transaction.
    $user = User::create([
        'name' => 'MF03 Test',
        'email' => Str::uuid().'@test.invalid',
        'password' => Str::random(32),
    ]);

    $createdBy = (int) $user->id;

    $vendorCode = 'TEST-'.Str::random(8);
    $billNumber = 'MF03-'.Str::random(8);

    $data = [
        'vendor_code' => $vendorCode,
        'vendor_name' => 'MF03 Test Vendor',
        'bill_number' => $billNumber,
        'bill_date' => '2026-12-30',
        'currency' => 'VND',
        'po_code' => null,
        'subtotal' => '100000',
        'tax_total' => '10000',
        'total' => '110000',
    ];

    $intake = new VendorBillIntakeService();

    // 1. Tạo Vendor Bill hợp lệ.
    $billId = $intake->create($data, $createdBy);

    check(
        $billId > 0
        && DB::table('invoice_vendor_bills')
            ->where('id', $billId)
            ->exists(),
        'Tạo Vendor Bill hợp lệ'
    );

    // 2. Chặn trùng vendor_code + bill_number.
    check(
        rejected(fn () => $intake->create($data, $createdBy)),
        'Chặn hóa đơn trùng nhà cung cấp và số hóa đơn'
    );

    // Dùng storage tạm, không ghi vào storage chung.
    $attachmentService = new VendorBillAttachmentService('mf03_test');

    // 3. Upload PDF hợp lệ.
    $pdf = makeUpload(
        'invoice.pdf',
        "%PDF-1.4\nMF03 TEST PDF\n%%EOF",
        'application/pdf'
    );

    $attachmentId = $attachmentService->attach(
        $billId,
        $pdf,
        $createdBy
    );

    $attachment = DB::table('invoice_attachments')
        ->where('id', $attachmentId)
        ->first();

    check(
        $attachment !== null
        && $attachment->disk === 'mf03_test'
        && Storage::disk('mf03_test')->exists($attachment->file_path),
        'Upload PDF và lưu metadata thành công'
    );

    $attachmentCount = DB::table('invoice_attachments')
        ->where('vendor_bill_id', $billId)
        ->count();

    // 4. Chặn file lớn hơn 10 MB.
    $largePdf = makeUpload(
        'large.pdf',
        "%PDF-1.4\n".str_repeat('A', 10 * 1024 * 1024 + 1),
        'application/pdf'
    );

    check(
        rejected(fn () => $attachmentService->attach(
            $billId,
            $largePdf,
            $createdBy
        )),
        'Chặn file vượt quá 10 MB'
    );

    // 5. Chặn file sai định dạng.
    $textFile = makeUpload(
        'invalid.txt',
        'This is not a PDF, JPG or PNG.',
        'text/plain'
    );

    check(
        rejected(fn () => $attachmentService->attach(
            $billId,
            $textFile,
            $createdBy
        )),
        'Chặn file không thuộc PDF, JPG, PNG'
    );

    // 6. Chặn upload vào Vendor Bill không tồn tại.
    $missingBillId = (int) DB::table('invoice_vendor_bills')->max('id')
        + 1000000;

    check(
        rejected(fn () => $attachmentService->attach(
            $missingBillId,
            $pdf,
            $createdBy
        )),
        'Chặn upload vào Vendor Bill không tồn tại'
    );

    // 7. Các upload bị từ chối không tạo thêm metadata.
    check(
        DB::table('invoice_attachments')
            ->where('vendor_bill_id', $billId)
            ->count() === $attachmentCount,
        'Các upload bị từ chối không tạo metadata'
    );

    // 8. Kiểm tra HTTP middleware: user thiếu quyền invoicing.create.
    $httpUser = User::create([
        'name' => 'MF03 HTTP Test',
        'email' => Str::uuid().'@test.invalid',
        'password' => Str::random(32),
    ]);

    // User được vào module nhưng không có quyền tạo/upload.
    $httpUser->givePermissionTo('access Invoicing');

    $request = \Illuminate\Http\Request::create(
        '/modules/invoicing/vendor-bills/'.$billId.'/attachments',
        'POST'
    );

    Auth::login($httpUser);

    $authorize = new \Illuminate\Auth\Middleware\Authorize(
        app(\Illuminate\Contracts\Auth\Access\Gate::class)
    );

    $moduleAccessGranted = false;
    $httpDenied = false;

    try {
        // User phải được phép truy cập module.
        $authorize->handle(
            $request,
            fn () => response('ACCESS_OK'),
            'access Invoicing'
        );

        $moduleAccessGranted = true;

        // User thiếu invoicing.create nên phải bị từ chối.
        $authorize->handle(
            $request,
            fn () => response('UPLOAD_ALLOWED'),
            'invoicing.create'
        );
    } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
        $httpDenied = $moduleAccessGranted;
    } finally {
        Auth::logout();
    }

    check(
        $httpDenied,
        'HTTP middleware chặn user thiếu quyền invoicing.create'
    );

    // 9. Người khác (không phải người tạo, không có quyền duyệt/phát hành) không được upload.
    $before = DB::table('invoice_attachments')->where('vendor_bill_id', $billId)->count();
    $request->setUserResolver(fn () => $httpUser);
    $status = null;

    try {
        app(\Modules\Invoicing\Http\Controllers\VendorBillController::class)
            ->upload($request, $billId, $attachmentService);
    } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
        $status = $e->getStatusCode();
    }

    check(
        $status === 403
        && DB::table('invoice_attachments')->where('vendor_bill_id', $billId)->count() === $before,
        'Người khác không upload được vào Vendor Bill không phải của mình'
    );

} finally {
    // Hoàn tác toàn bộ dữ liệu database.
    if (DB::transactionLevel() > 0) {
        DB::rollBack();
    }

    // Xóa các file upload tạm.
    File::deleteDirectory($storageRoot);

    // Xóa file nguồn dùng để mô phỏng upload.
    foreach ($tempFiles as $path) {
        if (is_file($path)) {
            unlink($path);
        }
    }
}

echo PHP_EOL;
echo "MF03 TEST: ".($failed === 0 ? 'ALL PASS' : 'HAS FAILURE').PHP_EOL;

exit($failed === 0 ? 0 : 1);
