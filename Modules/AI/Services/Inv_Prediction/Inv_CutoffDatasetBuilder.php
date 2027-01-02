<?php

namespace Modules\AI\Services\Inv_Prediction;

/** Dựng dataset: chỉ giữ thông tin đã khả dụng tại hoặc trước T0. */
class Inv_CutoffDatasetBuilder
{
    public function __construct(private Inv_CutoffConfig $config)
    {
    }

    /**
     * @param array $invoices mỗi phần tử: invoice_id, customer_id, available_at,
     *                        features => [tên => ['value' => ..., 'available_at' => ...]]
     */
    public function build(array $invoices): array
    {
        $rows = [];

        foreach ($invoices as $invoice) {
            // Hóa đơn chưa tồn tại tại T0 (hoặc không rõ thời điểm) thì bỏ.
            if (!$this->isAvailable($invoice['available_at'] ?? null)) {
                continue;
            }

            $features = [];
            foreach ($invoice['features'] ?? [] as $name => $feature) {
                if (in_array(strtolower((string) $name), Inv_CutoffConfig::FORBIDDEN_FEATURES, true)) {
                    continue;
                }
                if ($this->isAvailable($feature['available_at'] ?? null)) {
                    $features[$name] = $feature;
                }
            }

            $rows[] = [
                'invoice_id' => $invoice['invoice_id'],
                'customer_id' => $invoice['customer_id'],
                'cutoff' => $this->config->t0->format(Inv_CutoffConfig::FORMAT),
                'features' => $features,
            ];
        }

        return $rows;
    }

    private function isAvailable(mixed $availableAt): bool
    {
        $date = Inv_CutoffConfig::parse($availableAt);

        return $date !== null && $date <= $this->config->t0;
    }
}
