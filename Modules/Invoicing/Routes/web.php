<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;
use Modules\Invoicing\Http\Controllers\InvoiceController;
use Modules\Invoicing\Http\Controllers\VendorBillController;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:Invoicing; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/invoicing', '/modules/invoicing/examples')
    ->middleware(['auth', 'can:access Invoicing'])->name('modules.invoicing.index');
ExampleRoutes::register('Invoicing', 'invoicing');

// MF-01: lập hóa đơn nháp từ nguồn
Route::prefix('modules/invoicing/invoices')->name('invoicing.invoices.')
    ->middleware(['auth', 'can:access Invoicing'])->group(function (): void {
        Route::get('/', [InvoiceController::class, 'index'])->middleware('can:invoicing.view')->name('index');
        Route::get('/create', [InvoiceController::class, 'create'])->middleware('can:invoicing.create')->name('create');
        Route::post('/', [InvoiceController::class, 'store'])->middleware('can:invoicing.create')->name('store');
        Route::get('/{invoice}', [InvoiceController::class, 'show'])->middleware('can:invoicing.view')->whereNumber('invoice')->name('show');
        Route::put('/{invoice}', [InvoiceController::class, 'update'])->middleware('can:invoicing.create')->whereNumber('invoice')->name('update');
        // MF-02
        Route::post('/{invoice}/submit', [InvoiceController::class, 'submit'])->middleware('can:invoicing.create')->whereNumber('invoice')->name('submit');
        Route::post('/{invoice}/cancel', [InvoiceController::class, 'cancel'])->middleware('can:invoicing.cancel')->whereNumber('invoice')->name('cancel');
        Route::post('/{invoice}/reject', [InvoiceController::class, 'reject'])->middleware('can:invoicing.approve')->whereNumber('invoice')->name('reject');
        Route::post('/{invoice}/issue', [InvoiceController::class, 'issue'])->middleware(['can:invoicing.approve', 'can:invoicing.issue'])->whereNumber('invoice')->name('issue');
    });

Route::prefix('modules/invoicing')->name('invoicing.')->middleware(['auth', 'can:access Invoicing'])->group(function (): void {
    Route::get('/dashboard', [InvoiceController::class, 'dashboard'])->middleware('can:invoicing.view')->name('dashboard');
    Route::get('/approvals', [InvoiceController::class, 'approvals'])->middleware('can:invoicing.approve')->name('approvals');
});

// MF-03: Vendor Bill Intake và quản lý tệp đính kèm
Route::prefix('modules/invoicing/vendor-bills')
    ->name('invoicing.vendor-bills.')
    ->middleware(['auth', 'can:access Invoicing'])
    ->group(function (): void {
        Route::get('/', [VendorBillController::class, 'index'])
            ->middleware('can:invoicing.view')
            ->name('index');

        Route::get('/create', [VendorBillController::class, 'create'])
            ->middleware('can:invoicing.create')
            ->name('create');

        Route::post('/', [VendorBillController::class, 'store'])
            ->middleware('can:invoicing.create')
            ->name('store');

        Route::get('/{vendorBill}', [VendorBillController::class, 'show'])
            ->middleware('can:invoicing.view')
            ->whereNumber('vendorBill')
            ->name('show');

        Route::post('/{vendorBill}/attachments', [VendorBillController::class, 'upload'])
            ->middleware('can:invoicing.create')
            ->whereNumber('vendorBill')
            ->name('attachments.upload');

        Route::get('/{vendorBill}/attachments/{attachment}', [VendorBillController::class, 'download'])
            ->middleware('can:invoicing.view')
            ->whereNumber('vendorBill')
            ->whereNumber('attachment')
            ->name('attachments.download');
    });

