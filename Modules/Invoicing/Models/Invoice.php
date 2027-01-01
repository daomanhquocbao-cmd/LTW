<?php

namespace Modules\Invoicing\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $table = 'invoices';
    protected $guarded = [];

    protected $casts = ['due_date' => 'date', 'version' => 'integer', 'status' => InvoiceStatus::class];

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function approvals()
    {
        return $this->hasMany(InvoiceApproval::class);
    }

    public function number()
    {
        return $this->hasOne(InvoiceNumber::class);
    }

    public function taxes()
    {
        return $this->hasMany(InvoiceTax::class);
    }

    /** Trường còn thiếu trước khi được gửi duyệt. */
    public function missingFields(): array
    {
        return array_keys(array_filter([
            'Khách hàng' => $this->partner_name === '',
            'Hạn trả' => $this->due_date === null,
        ]));
    }
}
