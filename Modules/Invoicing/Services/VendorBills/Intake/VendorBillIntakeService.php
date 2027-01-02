<?php

declare(strict_types=1);

namespace Modules\Invoicing\Services\VendorBills\Intake;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\QueryException;

final class VendorBillIntakeService
{
    /**
     * Tao hoa don nha cung cap o trang thai draft.
     * Kiem tra trung theo vendor_code + bill_number.
     */
    public function create(array $data, int $createdBy): int
    {
        $vendorCode = trim((string) ($data['vendor_code'] ?? ''));
        $vendorName = trim((string) ($data['vendor_name'] ?? ''));
        $billNumber = trim((string) ($data['bill_number'] ?? ''));
        $billDate = trim((string) ($data['bill_date'] ?? ''));
        $currency = strtoupper(trim((string) ($data['currency'] ?? '')));
        $poCode = trim((string) ($data['po_code'] ?? ''));

        $subtotal = $data['subtotal'] ?? 0;
        $taxTotal = $data['tax_total'] ?? 0;
        $total = $data['total'] ?? 0;

        $validatedData = [
            'vendor_code' => $vendorCode,
            'vendor_name' => $vendorName,
            'bill_number' => $billNumber,
            'bill_date' => $billDate,
            'currency' => $currency,
            'po_code' => $poCode === '' ? null : $poCode,
            'subtotal' => $subtotal,
            'tax_total' => $taxTotal,
            'total' => $total,
        ];

        Validator::make($validatedData, [
            'vendor_code' => ['required', 'string', 'max:60'],
            'vendor_name' => ['required', 'string', 'max:255'],
            'bill_number' => ['required', 'string', 'max:60'],
            'bill_date' => ['required', 'date_format:Y-m-d'],
            'currency' => ['required', 'regex:/^[A-Z]{3}$/'],
            'po_code' => ['nullable', 'string', 'max:60'],
            'subtotal' => ['numeric', 'min:0', 'decimal:0,2', 'max:9999999999999999.99'],
            'tax_total' => ['numeric', 'min:0', 'decimal:0,2', 'max:9999999999999999.99'],
            'total' => ['numeric', 'min:0', 'decimal:0,2', 'max:9999999999999999.99'],
        ], [
            'vendor_code.required' => 'Vui long nhap ma nha cung cap.',
            'vendor_code.max' => 'Ma nha cung cap khong duoc vuot qua 60 ky tu.',
            'vendor_name.required' => 'Vui long nhap ten nha cung cap.',
            'bill_number.required' => 'Vui long nhap so hoa don.',
            'bill_number.max' => 'So hoa don khong duoc vuot qua 60 ky tu.',
            'bill_date.date_format' => 'Ngay hoa don phai co dinh dang YYYY-MM-DD.',
            'currency.regex' => 'Ma tien te phai gom dung 3 chu cai, vi du VND.',
            'subtotal.min' => 'Tien truoc thue khong duoc am.',
            'tax_total.min' => 'Tien thue khong duoc am.',
            'total.min' => 'Tong tien khong duoc am.',
        ])->validate();

        $duplicate = DB::table('invoice_vendor_bills')
            ->where('vendor_code', $vendorCode)
            ->where('bill_number', $billNumber)
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'bill_number' => 'Hoa don nay da ton tai voi nha cung cap da chon.',
            ]);
        }

        try {
            return (int) DB::table('invoice_vendor_bills')->insertGetId([
                'created_by' => $createdBy,
                'vendor_code' => $vendorCode,
                'vendor_name' => $vendorName,
                'bill_number' => $billNumber,
                'bill_date' => $billDate,
                'po_code' => $validatedData['po_code'],
                'currency' => $currency,
                'subtotal' => $subtotal,
                'tax_total' => $taxTotal,
                'total' => $total,
                'status' => 'draft',
                'version' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (QueryException $exception) {
            $duplicateAfterFailure = DB::table('invoice_vendor_bills')
                ->where('vendor_code', $vendorCode)
                ->where('bill_number', $billNumber)
                ->exists();

            if ($duplicateAfterFailure) {
                throw ValidationException::withMessages([
                    'bill_number' => 'Hoa don nay da ton tai voi nha cung cap da chon.',
                ]);
            }

            throw $exception;
        }
    }
}
