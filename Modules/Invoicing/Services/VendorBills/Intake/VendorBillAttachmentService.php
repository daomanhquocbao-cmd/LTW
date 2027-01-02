<?php

declare(strict_types=1);

namespace Modules\Invoicing\Services\VendorBills\Intake;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

final class VendorBillAttachmentService
{
    private const MAX_FILE_SIZE = 10 * 1024 * 1024;

    private const ALLOWED_MIME_TYPES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    public function __construct(
        private readonly string $disk = 'local'
    ) {}

    /**
     * Luu file dinh kem cho Vendor Bill.
     */
    public function attach(
        int $vendorBillId,
        UploadedFile $file,
        int $uploadedBy
    ): int {
        if (!$file->isValid()) {
            throw ValidationException::withMessages([
                'attachment' => 'File upload khong hop le.',
            ]);
        }

        $fileSize = $file->getSize();

        if ($fileSize === false || $fileSize <= 0) {
            throw ValidationException::withMessages([
                'attachment' => 'File rong hoac khong doc duoc dung luong.',
            ]);
        }

        if ($fileSize > self::MAX_FILE_SIZE) {
            throw ValidationException::withMessages([
                'attachment' => 'Dung luong file khong duoc vuot qua 10 MB.',
            ]);
        }

        $mimeType = $file->getMimeType();

        if (!isset(self::ALLOWED_MIME_TYPES[$mimeType])) {
            throw ValidationException::withMessages([
                'attachment' => 'Chi chap nhan file PDF, JPG hoac PNG.',
            ]);
        }

        $extension = self::ALLOWED_MIME_TYPES[$mimeType];

        $billExists = DB::table('invoice_vendor_bills')
            ->where('id', $vendorBillId)
            ->exists();

        if (!$billExists) {
            throw ValidationException::withMessages([
                'vendor_bill_id' => 'Vendor Bill khong ton tai.',
            ]);
        }

        $originalName = basename(
            str_replace('\\', '/', $file->getClientOriginalName())
        );

        if ($originalName === '' || strlen($originalName) > 255) {
            throw ValidationException::withMessages([
                'attachment' => 'Ten file khong hop le hoac qua dai.',
            ]);
        }

        $realPath = $file->getRealPath();

        if ($realPath === false) {
            throw new RuntimeException('Khong doc duoc file tam.');
        }

        $sha256 = hash_file('sha256', $realPath);

        if ($sha256 === false) {
            throw new RuntimeException('Khong the tinh SHA-256 cua file.');
        }

        $storedFilename = Str::uuid()->toString() . '.' . $extension;
        $directory = 'vendor-bills/' . $vendorBillId;

        $storedPath = null;

        try {
            $storedPath = Storage::disk($this->disk)->putFileAs(
                $directory,
                $file,
                $storedFilename
            );

            if ($storedPath === false) {
                throw new RuntimeException('Khong the luu file hoa don.');
            }

            return (int) DB::table('invoice_attachments')->insertGetId([
                'vendor_bill_id' => $vendorBillId,
                'original_filename' => $originalName,
                'stored_filename' => $storedFilename,
                'disk' => $this->disk,
                'file_path' => $storedPath,
                'mime_type' => $mimeType,
                'file_extension' => $extension,
                'size_bytes' => $fileSize,
                'sha256' => $sha256,
                'upload_status' => 'uploaded',
                'uploaded_by' => $uploadedBy,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (Throwable $exception) {
            if ($storedPath !== null && $storedPath !== false) {
                try {
                    Storage::disk($this->disk)->delete($storedPath);
                } catch (Throwable $cleanupException) {
                    // Khong de loi cleanup che mat loi goc.
                }
            }

            throw $exception;
        }
    }
}
