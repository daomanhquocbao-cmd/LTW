<?php

namespace Modules\Invoicing\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceApproval extends Model
{
    protected $table = 'invoice_approvals';
    protected $guarded = [];
}
