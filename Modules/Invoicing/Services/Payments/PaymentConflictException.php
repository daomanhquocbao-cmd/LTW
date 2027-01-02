<?php

declare(strict_types=1);

namespace Modules\Invoicing\Services\Payments;

use RuntimeException;

/** Controller đổi ngoại lệ này thành HTTP 409. */
final class PaymentConflictException extends RuntimeException {}

