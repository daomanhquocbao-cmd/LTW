<?php

namespace Modules\AI\Services\Inv_Prediction;

/** Phát hiện rò rỉ dữ liệu. Trả về danh sách lỗi, không sửa dữ liệu. */
class Inv_LeakageChecker
{
    /** Kiểm tra từng feature so với cutoff của chính dòng đó. */
    public function checkFeatures(array $rows): array
    {
        $issues = [];

        foreach ($rows as $row) {
            $id = $row['invoice_id'];
            $cutoff = Inv_CutoffConfig::parse($row['cutoff'] ?? null);
            if ($cutoff === null) {
                $issues[] = $this->issue('INVALID_CUTOFF', 'error', $id);
                continue;
            }

            foreach ($row['features'] ?? [] as $name => $feature) {
                if (in_array(strtolower((string) $name), Inv_CutoffConfig::FORBIDDEN_FEATURES, true)) {
                    $issues[] = $this->issue('FORBIDDEN_FEATURE', 'error', $id, $name);
                }

                $availableAt = Inv_CutoffConfig::parse($feature['available_at'] ?? null);
                if ($availableAt === null) {
                    $issues[] = $this->issue('MISSING_AVAILABLE_AT', 'error', $id, $name);
                } elseif ($availableAt > $cutoff) {
                    $issues[] = $this->issue('FUTURE_FEATURE', 'error', $id, $name);
                }
            }
        }

        return $issues;
    }

    /**
     * Trùng invoice_id là lỗi. Trùng customer_id chỉ là cảnh báo, vì chia theo
     * thời gian thì một khách hàng có thể xuất hiện ở cả hai tập.
     */
    public function checkOverlap(array $train, array $test): array
    {
        $issues = [];

        foreach (['invoice_id' => 'error', 'customer_id' => 'warning'] as $key => $severity) {
            $common = array_intersect(
                array_unique(array_column($train, $key)),
                array_unique(array_column($test, $key))
            );
            foreach ($common as $value) {
                $issues[] = $this->issue('OVERLAP_' . strtoupper($key), $severity, $value);
            }
        }

        return $issues;
    }

    /** Định dạng báo cáo leakage. */
    public function report(array $train, array $test): array
    {
        $issues = array_merge(
            $this->checkFeatures(array_merge($train, $test)),
            $this->checkOverlap($train, $test)
        );
        // Tập rỗng thì chưa kiểm được gì, không được tính là đạt.
        if ($train === [] || $test === []) {
            $issues[] = $this->issue('EMPTY_SPLIT', 'error', null);
        }

        $errors = count(array_filter($issues, fn ($i) => $i['severity'] === 'error'));

        return [
            'train_rows' => count($train),
            'test_rows' => count($test),
            'errors' => $errors,
            'warnings' => count($issues) - $errors,
            'passed' => $errors === 0,
            'issues' => $issues,
        ];
    }

    private function issue(string $code, string $severity, mixed $id, ?string $feature = null): array
    {
        return ['code' => $code, 'severity' => $severity, 'id' => $id, 'feature' => $feature];
    }
}
