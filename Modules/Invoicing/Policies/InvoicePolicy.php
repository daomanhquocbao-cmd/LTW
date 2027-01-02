<?php

namespace Modules\Invoicing\Policies;

use App\Models\User;
use Modules\Invoicing\Models\Invoice;

/** Người duyệt/phát hành xem mọi hóa đơn; người khác chỉ xem hóa đơn mình lập. */
final class InvoicePolicy
{
    public function view(User $user, Invoice $invoice): bool
    {
        if (! $user->can('invoicing.view')) {
            return false;
        }

        return $user->can('invoicing.approve') || $user->can('invoicing.issue')
            || (int) $invoice->created_by === (int) $user->id;
    }
}
