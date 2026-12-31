MoneyService · PHP
<?php
 
declare(strict_types=1);
 
namespace Modules\Invoicing\Services\Money;
 
use InvalidArgumentException;
 
/**
 * Tính tiền/thuế phía máy chủ (W2-C1). Chỉ dùng chuỗi + bcmath, không dùng float.
 * Chính sách đọc từ config('invoicing_money.money'); giá trị chưa chốt ở G0 là tạm.
 */
final class MoneyService
{
    private const PRECISION = 20;
 
    // Trần của cột DECIMAL(18,2)
    private const MAX_AMOUNT = '9999999999999999.99';
 
    public function __construct(private readonly array $options = []) {}
 
    public function calculateLineAmount(string $quantity, string $unitPrice, int $scale): string
    {
        $this->assertDecimal($quantity, 3, 'quantity');
        $this->assertDecimal($unitPrice, $scale, 'unit_price');
 
        return $this->limit($this->round(
            bcmul($quantity, $unitPrice, self::PRECISION),
            $this->options['rounding_mode'] ?? '',
            $scale
        ));
    }
 
    public function calculateTax(string $amount, int $taxRateBps, string $roundingMode, int $scale): string
    {
        $this->assertDecimal($amount, $scale, 'amount');
        if ($taxRateBps < 0 || $taxRateBps > 10000) {
            throw new InvalidArgumentException('tax_rate_bps phải từ 0 đến 10000.');
        }
        $raw = bcdiv(bcmul($amount, (string) $taxRateBps, self::PRECISION), '10000', self::PRECISION);
 
        return $this->round($raw, $roundingMode, $scale);
    }
 
    /**
     * @param array $lines  [['quantity' => '2', 'unit_price' => '10.00', 'tax_rate_bps' => 800], ...]
     * @param array $config config('invoicing_money.money')
     */
    public function calculateTotals(array $lines, array $config): array
    {
        if ($lines === []) {
            throw new InvalidArgumentException('Hóa đơn phải có ít nhất một dòng.');
        }
        foreach (['scale', 'rounding_mode', 'tax_rounding_level'] as $key) {
            if (! isset($config[$key])) {
                throw new InvalidArgumentException("Thiếu cấu hình {$key}.");
            }
        }
        $scale = (int) $config['scale'];
        $mode = (string) $config['rounding_mode'];
        $level = $config['tax_rounding_level'];
        if (! in_array($level, ['line', 'total'], true)) {
            throw new InvalidArgumentException('tax_rounding_level phải là line hoặc total.');
        }
        $calculator = new self($config);
        $zero = bcadd('0', '0', $scale);
        $subtotal = $zero;
        $groups = [];
        $result = [];
 
        foreach ($lines as $line) {
            $rate = $line['tax_rate_bps'] ?? $config['default_tax_rate_bps'] ?? null;
            if (! is_int($rate)) {
                throw new InvalidArgumentException('Chưa có thuế suất: nhập tax_rate_bps hoặc cấu hình mặc định.');
            }
            $amount = $calculator->calculateLineAmount($line['quantity'], $line['unit_price'], $scale);
            $subtotal = bcadd($subtotal, $amount, $scale);
            $groups[$rate] ??= ['rate_bps' => $rate, 'base_amount' => $zero, 'tax_amount' => $zero];
            $groups[$rate]['base_amount'] = bcadd($groups[$rate]['base_amount'], $amount, $scale);
            if ($level === 'line') {
                $tax = $this->calculateTax($amount, $rate, $mode, $scale);
                $groups[$rate]['tax_amount'] = bcadd($groups[$rate]['tax_amount'], $tax, $scale);
            }
            $result[] = $line + ['line_total' => $amount];
        }
 
        $taxTotal = $zero;
        foreach ($groups as $rate => $group) {
            if ($level === 'total') {
                $groups[$rate]['tax_amount'] = $this->calculateTax($group['base_amount'], $rate, $mode, $scale);
            }
            $taxTotal = bcadd($taxTotal, $groups[$rate]['tax_amount'], $scale);
        }
 
        return [
            'lines' => $result,
            'taxes' => array_values($groups),
            'subtotal' => $this->limit($subtotal),
            'tax_total' => $this->limit($taxTotal),
            'total' => $this->limit(bcadd($subtotal, $taxTotal, $scale)),
        ];
    }
 
    private function assertDecimal(string $value, int $maxDecimals, string $field): void
    {
        $decimals = strlen(explode('.', $value)[1] ?? '');
        if (preg_match('/\A\d{1,16}(\.\d+)?\z/', $value) !== 1 || $decimals > $maxDecimals) {
            throw new InvalidArgumentException("{$field} phải là số không âm, tối đa {$maxDecimals} số lẻ.");
        }
    }
 
    private function limit(string $amount): string
    {
        if (bccomp($amount, self::MAX_AMOUNT, 2) > 0) {
            throw new InvalidArgumentException('Số tiền vượt giới hạn DECIMAL(18,2).');
        }
 
        return $amount;
    }
 
    private function round(string $value, string $mode, int $scale): string
    {
        if (! in_array($mode, ['half_up', 'half_even', 'down'], true) || $scale < 0 || $scale > 2) {
            throw new InvalidArgumentException('Cấu hình làm tròn không hợp lệ.');
        }
        $cut = bcadd($value, '0', $scale);
        if ($mode === 'down') {
            return $cut;
        }
        $unit = bcdiv('1', bcpow('10', (string) $scale), $scale);
        $half = bcdiv($unit, '2', $scale + 1);
        $cmp = bccomp(bcsub($value, $cut, self::PRECISION), $half, self::PRECISION);
        $odd = (int) substr($cut, -1) % 2 === 1;
 
        return $cmp > 0 || ($cmp === 0 && ($mode === 'half_up' || $odd))
            ? bcadd($cut, $unit, $scale)
            : $cut;
    }
}