<?php

namespace Modules\Invoicing\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceNumber extends Model
{
    protected $table = 'invoice_numbers';
    protected $guarded = [];
}
