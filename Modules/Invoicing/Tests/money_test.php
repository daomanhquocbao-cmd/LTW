<?php

declare(strict_types=1);

require __DIR__.'/../Services/Money/MoneyService.php';

use Modules\Invoicing\Services\Money\MoneyService;

$failed = 0;
function check(string $name, mixed $expected, mixed $actual): void
{
    global $failed;
    $ok = $expected === $actual;
    $failed += $ok ? 0 : 1;
    echo ($ok ? 'PASS ' : 'FAIL ').$name.($ok ? '' : ' => '.var_export($actual, true)).PHP_EOL;
}
function throwsInvalid(callable $fn): bool
{
    try {
        $fn();
    } catch (InvalidArgumentException) {
        return true;
    }

    return false;
}

$config = ['scale' => 2, 'rounding_mode' => 'half_up', 'tax_rounding_level' => 'line', 'default_tax_rate_bps' => null];
$money = new MoneyService($config);

check('tiền lẻ 0.10 x 3', '0.30', $money->calculateLineAmount('3', '0.10', 2));
check('số lượng lẻ, half_up', '0.02', $money->calculateLineAmount('1.500', '0.01', 2));
check('thuế half_up', '0.13', $money->calculateTax('1.25', 1000, 'half_up', 2));
check('thuế half_even', '0.12', $money->calculateTax('1.25', 1000, 'half_even', 2));
check('thuế half_even lên', '0.14', $money->calculateTax('1.35', 1000, 'half_even', 2));
check('thuế down', '0.12', $money->calculateTax('1.29', 1000, 'down', 2));

$lines = array_fill(0, 3, ['quantity' => '1', 'unit_price' => '0.05', 'tax_rate_bps' => 1000]);
$byLine = $money->calculateTotals($lines, $config);
$byTotal = $money->calculateTotals($lines, ['tax_rounding_level' => 'total'] + $config);
check('thuế theo dòng', '0.03', $byLine['tax_total']);
check('thuế theo tổng', '0.02', $byTotal['tax_total']);
check('tổng cộng', '0.18', $byLine['total']);

check('chặn thiếu thuế suất', true, throwsInvalid(fn () => $money->calculateTotals([['quantity' => '1', 'unit_price' => '1']], $config)));
check('chặn số âm', true, throwsInvalid(fn () => $money->calculateLineAmount('-1', '1', 2)));
check('chặn quá số lẻ', true, throwsInvalid(fn () => $money->calculateLineAmount('1', '1.001', 2)));
check('chặn vượt cột DB', true, throwsInvalid(fn () => $money->calculateLineAmount('1000', '9999999999999999', 2)));

exit($failed === 0 ? 0 : 1);