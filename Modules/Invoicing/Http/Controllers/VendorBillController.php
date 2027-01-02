<?php

declare(strict_types=1);

namespace Modules\Invoicing\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Modules\Invoicing\Services\VendorBills\Intake\VendorBillIntakeService;
use Modules\Invoicing\Services\VendorBills\Intake\VendorBillAttachmentService;

class VendorBillController extends Controller
{
    /**
     * Danh sach hoa don nha cung cap.
     */
    public function index(Request $request)
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:30'],
        ]);

        $bills = DB::table('invoice_vendor_bills')
            ->when(
                ! $this->canViewAll($request),
                fn ($query) => $query->where('created_by', $request->user()->id)
            )
            ->when($filter['q'] ?? null, function ($query, $value) {
                $query->where(function ($where) use ($value) {
                    $where->whereLike('vendor_code', "%{$value}%")
                        ->orWhereLike('vendor_name', "%{$value}%")
                        ->orWhereLike('bill_number', "%{$value}%");
                });
            })
            ->when(
                $filter['status'] ?? null,
                fn ($query, $value) => $query->where('status', $value)
            )
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('invoicing::vendor-bills.index', compact('bills', 'filter'));
    }

    /**
     * Form tao Vendor Bill.
     */
    public function create()
    {
        return view('invoicing::vendor-bills.create');
    }

    /**
     * Luu Vendor Bill moi.
     */
    public function store(Request $request, VendorBillIntakeService $service)
    {
        $data = $request->validate([
            'vendor_code' => ['required', 'string', 'max:60'],
            'vendor_name' => ['required', 'string', 'max:255'],
            'bill_number' => ['required', 'string', 'max:60'],
            'bill_date' => ['required', 'date_format:Y-m-d'],
            'currency' => ['required', 'regex:/^[A-Z]{3}$/'],
            'po_code' => ['nullable', 'string', 'max:60'],
            'subtotal' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'tax_total' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'total' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
        ]);

        $billId = $service->create($data, (int) $request->user()->id);

        return redirect()
            ->route('invoicing.vendor-bills.show', $billId)
            ->with('status', 'Đã tạo hóa đơn nhà cung cấp.');
    }

    /**
     * Xem chi tiet Vendor Bill.
     */
    public function show(Request $request, int $vendorBill)
    {
        $bill = DB::table('invoice_vendor_bills')
            ->where('id', $vendorBill)
            ->first();

        abort_if($bill === null, 404);

        $this->authorizeBill($request, $bill);

        $items = DB::table('invoice_vendor_bill_items')
            ->where('vendor_bill_id', $vendorBill)
            ->orderBy('id')
            ->get();

        $attachments = DB::table('invoice_attachments')
            ->where('vendor_bill_id', $vendorBill)
            ->latest('id')
            ->get();

        return view(
            'invoicing::vendor-bills.show',
            compact('bill', 'items', 'attachments')
        );
    }

    /**
     * Upload file dinh kem.
     */
    public function upload(
        Request $request,
        int $vendorBill,
        VendorBillAttachmentService $service
    ) {
        $bill = DB::table('invoice_vendor_bills')
            ->where('id', $vendorBill)
            ->first();

        abort_if($bill === null, 404);

<<<<<<< Updated upstream
=======
        $this->authorizeBill($request, $bill);

>>>>>>> Stashed changes
        $request->validate([
            'attachment' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png'],
        ]);

        $service->attach(
            $vendorBill,
            $request->file('attachment'),
            (int) $request->user()->id
        );

        return redirect()
            ->route('invoicing.vendor-bills.show', $vendorBill)
            ->with('status', 'Đã tải tệp đính kèm lên.');
    }

    /**
     * Tai file dinh kem tu private storage.
     */
    public function download(
        Request $request,
        int $vendorBill,
        int $attachment
    ) {
        $bill = DB::table('invoice_vendor_bills')
            ->where('id', $vendorBill)
            ->first();

        abort_if($bill === null, 404);

        $this->authorizeBill($request, $bill);

        $file = DB::table('invoice_attachments')
            ->where('id', $attachment)
            ->where('vendor_bill_id', $vendorBill)
            ->first();

        abort_if($file === null, 404);

        abort_unless($file->disk === 'local', 404);

        $disk = Storage::disk('local');

        abort_unless($disk->exists($file->file_path), 404);

        return $disk->download(
            $file->file_path,
            $file->original_filename
        );
    }

    /**
     * Nguoi duoc phep xem tat ca Vendor Bill.
     */
    private function canViewAll(Request $request): bool
    {
        $user = $request->user();

        return $user->can('invoicing.approve')
            || $user->can('invoicing.issue');
    }

    /**
     * Chi nguoi tao hoac nguoi co quyen duyet/phat hanh duoc xem.
     */
    private function authorizeBill(Request $request, object $bill): void
    {
        $user = $request->user();

        $allowed = (int) $bill->created_by === (int) $user->id
            || $user->can('invoicing.approve')
            || $user->can('invoicing.issue');

        abort_unless($allowed, 403);
    }
}
