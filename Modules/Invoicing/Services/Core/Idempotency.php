<?php

namespace Modules\Invoicing\Services\Core;

use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class Idempotency
{
    public function run(int $userId, string $action, string $key, array $payload, Closure $work): array
    {
        $where = ['user_id' => $userId, 'action' => $action, 'idem_key' => $key];
        $hash = hash('sha256', json_encode($payload));

        try {
            return DB::transaction(function () use ($where, $hash, $work) {
                $id = DB::table('invoice_idempotency_keys')->insertGetId(
                    $where + ['request_hash' => $hash, 'created_at' => now(), 'updated_at' => now()]
                );
                $result = $work();
                DB::table('invoice_idempotency_keys')->where('id', $id)
                    ->update(['response' => json_encode($result)]);

                return $result;
            });
        } catch (UniqueConstraintViolationException $e) {
            $old = DB::table('invoice_idempotency_keys')->where($where)->first();
            if (! $old) {
                throw $e;
            }
            abort_if($old->request_hash !== $hash, 409, 'Khóa đã dùng cho dữ liệu khác, hãy tải lại trang.');

            return json_decode($old->response, true);
        }
    }
}