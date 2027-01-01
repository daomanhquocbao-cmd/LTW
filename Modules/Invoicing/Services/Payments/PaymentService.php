<?php

declare(strict_types=1);

namespace Modules\Invoicing\Services\Payments;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Khung MF-04 (W2-C2): ghi nhận thanh toán có bằng chứng, chống trùng theo mã tham chiếu.
 * Chưa phân bổ vào hóa đơn (W3-C1), chưa ghi audit (chờ Services/Core của A).
 * Nơi gọi phải tự kiểm tra quyền.
 */
final class PaymentService
{
    /**
     * @return array{payment: object, created: bool}
     */
    public function record(
        string $reference,
        string $amount,
        string $currency,
        string $method,
        array $evidence,
        int $userId
    ): array {
        // Viết hoa để MySQL và PostgreSQL so trùng giống nhau
        $reference = mb_strtoupper(trim($reference));
        $currency = strtoupper(trim($currency));

        if ($reference === '' || mb_strlen($reference) > 100) {
            throw new InvalidArgumentException('Mã tham chiếu phải từ 1 đến 100 ký tự.');
        }
        if (preg_match('/\A\d{1,14}(\.\d{1,2})?\z/', $amount) !== 1 || bccomp($amount, '0', 2) <= 0) {
            throw new InvalidArgumentException('Số tiền phải lớn hơn 0, tối đa 2 số lẻ.');
        }
        if (preg_match('/\A[A-Z]{3}\z/', $currency) !== 1) {
            throw new InvalidArgumentException('Mã tiền tệ phải gồm 3 chữ cái.');
        }
        if ($method === '' || strlen($method) > 32) {
            throw new InvalidArgumentException('Phương thức phải từ 1 đến 32 ký tự.');
        }
        if (array_filter($evidence) === []) {
            throw new InvalidArgumentException('Cần bằng chứng xác nhận thanh toán.');
        }

        try {
            // transaction lồng tạo savepoint, để lỗi trùng không làm hỏng transaction ngoài trên pgsql
            DB::transaction(fn () => DB::table('invoice_payments')->insert([
                'payment_reference' => $reference,
                'status' => 'pending',
                'amount' => $amount,
                'currency' => $currency,
                'method' => $method,
                'metadata' => json_encode(['evidence' => $evidence], JSON_THROW_ON_ERROR),
                'created_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
            $created = true;
        } catch (UniqueConstraintViolationException) {
            $created = false;
        }

        $payment = DB::table('invoice_payments')->where('payment_reference', $reference)->first();

        if (! $created && (bccomp((string) $payment->amount, $amount, 4) !== 0
            || $payment->currency !== $currency || $payment->method !== $method)) {
            throw new PaymentConflictException('Mã tham chiếu đã dùng cho một khoản khác.');
        }

        return ['payment' => $payment, 'created' => $created];
    }
}