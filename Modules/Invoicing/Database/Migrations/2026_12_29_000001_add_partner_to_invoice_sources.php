<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MF-01 bước 2: bên mua và điều kiện thanh toán lấy từ đơn nguồn
        Schema::table('invoice_sources', function (Blueprint $t) {
            $t->string('partner_name')->nullable();
            $t->string('partner_tax_code', 30)->nullable();
            $t->unsignedSmallInteger('payment_term_days')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('invoice_sources', function (Blueprint $t) {
            $t->dropColumn(['partner_name', 'partner_tax_code', 'payment_term_days']);
        });
    }
};
