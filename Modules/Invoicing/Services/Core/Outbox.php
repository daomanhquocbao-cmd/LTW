<?php

namespace Modules\Invoicing\Services\Core;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class Outbox
{
    public function add(string $event, string $type, int $id, string $dedupeKey, array $payload): void
    {
        try {
            DB::transaction(fn () => DB::table('invoice_outbox')->insert([
                'event_type' => $event,
                'subject_type' => $type,
                'subject_id' => $id,
                'dedupe_key' => $dedupeKey,
                'payload' => json_encode($payload),
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        } catch (UniqueConstraintViolationException) {
            // đã ghi rồi thì bỏ qua
        }
    }

    public function confirm(string $dedupeKey): void
    {
        DB::table('invoice_outbox')->where('dedupe_key', $dedupeKey)
            ->update(['status' => 'confirmed', 'confirmed_at' => now(), 'updated_at' => now()]);
    }

    public function fail(string $dedupeKey, string $error): void
    {
        DB::table('invoice_outbox')->where('dedupe_key', $dedupeKey)->where('status', '!=', 'confirmed')
            ->update(['status' => 'failed', 'last_error' => $error, 'updated_at' => now()]);
    }
}