<?php

namespace Modules\Invoicing\Services\Core;

enum InvoiceStatus: string
{
    case Draft = 'draft';
    case PendingApproval = 'pending_approval';
    case PendingIssue = 'pending_issue';
    case Issued = 'issued';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function canMoveTo(self $to): bool
    {
        return in_array($to, match ($this) {
            self::Draft => [self::PendingApproval, self::Cancelled],
            self::PendingApproval => [self::Issued, self::PendingIssue, self::Draft],
            self::PendingIssue => [self::Issued],
            self::Issued => [self::PartiallyPaid, self::Paid, self::Cancelled],
            self::PartiallyPaid => [self::Paid],
            default => [],
        }, true);
    }
}