<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * W2-C4: số phiếu ghi giảm, khóa ngoại invoice_id, tiền 2 số lẻ như bảng invoices.
 * Dữ liệu cũ có hơn 2 số lẻ sẽ bị làm tròn khi đổi kiểu cột.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_credit_notes', function (Blueprint $t) {
            $t->dropUnique('uq_inv_cn_number');
        });
        Schema::table('invoice_credit_notes', function (Blueprint $t) {
            $t->dropColumn('credit_note_number');
            $t->foreign('invoice_id', 'fk_inv_cn_invoice_id')->references('id')->on('invoices');
        });

        // Tách bảng như invoice_numbers: phiếu nháp chưa có số, SQL Server không cho nhiều NULL trong unique
        Schema::create('invoice_credit_note_numbers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_credit_note_id')
                ->unique('inv_cnnum_note_uq')
                ->constrained('invoice_credit_notes', indexName: 'fk_inv_cnnum_note_id');
            $t->string('scope', 40);
            $t->string('number', 40);
            $t->timestamps();

            $t->unique(['scope', 'number'], 'inv_cnnum_uq');
        });

        $this->changeScale(2, 3);
    }

    public function down(): void
    {
        $this->changeScale(4, 4);

        Schema::dropIfExists('invoice_credit_note_numbers');

        Schema::table('invoice_credit_notes', function (Blueprint $t) {
            $t->dropForeign('fk_inv_cn_invoice_id');
            $t->string('credit_note_number', 100)->nullable()->unique('uq_inv_cn_number');
        });
    }

    private function changeScale(int $money, int $quantity): void
    {
        Schema::table('invoice_payments', function (Blueprint $t) use ($money) {
            $t->decimal('amount', 18, $money)->change();
        });
        Schema::table('invoice_payment_allocations', function (Blueprint $t) use ($money) {
            $t->decimal('allocated_amount', 18, $money)->change();
        });
        Schema::table('invoice_credit_notes', function (Blueprint $t) use ($money) {
            foreach (['subtotal', 'tax_amount', 'total_amount'] as $column) {
                $t->decimal($column, 18, $money)->default(0)->change();
            }
        });
        Schema::table('invoice_credit_note_items', function (Blueprint $t) use ($money, $quantity) {
            $t->decimal('quantity', 18, $quantity)->change();
            $t->decimal('unit_price', 18, $money)->change();
            $t->decimal('tax_amount', 18, $money)->default(0)->change();
            $t->decimal('line_total', 18, $money)->change();
        });
    }
};