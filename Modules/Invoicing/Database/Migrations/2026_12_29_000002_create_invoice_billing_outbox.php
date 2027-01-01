<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// TẠM: thay bằng bảng outbox của vai A (W2-A2) khi có.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_billing_outbox', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained('invoices');
            $t->string('event', 40);
            $t->text('payload');
            $t->string('status', 20)->default('pending'); // pending | confirmed | failed
            $t->timestamps();
            $t->unique(['invoice_id', 'event'], 'inv_outbox_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_billing_outbox');
    }
};
