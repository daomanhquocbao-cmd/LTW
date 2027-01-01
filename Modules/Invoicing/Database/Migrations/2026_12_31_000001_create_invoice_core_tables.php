<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_idempotency_keys', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->string('action', 60);
            $t->string('idem_key', 100);
            $t->string('request_hash', 64);
            $t->text('response')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'action', 'idem_key'], 'inv_core_idem_uq');
        });

        Schema::create('invoice_audit_logs', function (Blueprint $t) {
            $t->id();
            $t->string('subject_type', 60);
            $t->unsignedBigInteger('subject_id');
            $t->unsignedBigInteger('user_id');
            $t->string('from_status', 30)->nullable();
            $t->string('to_status', 30);
            $t->text('reason')->nullable();
            $t->timestamps();
            $t->index(['subject_type', 'subject_id'], 'inv_audit_subject_ix');
        });

        Schema::create('invoice_outbox', function (Blueprint $t) {
            $t->id();
            $t->string('event_type', 60);
            $t->string('subject_type', 60);
            $t->unsignedBigInteger('subject_id');
            $t->string('dedupe_key', 150)->unique('inv_outbox_dedupe_uq');
            $t->json('payload');
            $t->string('status', 20)->default('pending');
            $t->text('last_error')->nullable();
            $t->timestamp('confirmed_at')->nullable();
            $t->timestamps();
            $t->index('status', 'inv_outbox_status_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_outbox');
        Schema::dropIfExists('invoice_audit_logs');
        Schema::dropIfExists('invoice_idempotency_keys');
    }
};