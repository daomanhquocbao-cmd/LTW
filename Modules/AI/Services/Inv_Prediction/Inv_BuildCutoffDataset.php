<?php

// Cách chạy: php Inv_BuildCutoffDataset.php input.json output.json "2026-06-30 23:59:59"

use Modules\AI\Services\Inv_Prediction\Inv_CutoffConfig;
use Modules\AI\Services\Inv_Prediction\Inv_CutoffDatasetBuilder;

require_once __DIR__ . '/Inv_CutoffConfig.php';
require_once __DIR__ . '/Inv_CutoffDatasetBuilder.php';

if ($argc !== 4) {
    fwrite(STDERR, "Cach dung: php Inv_BuildCutoffDataset.php <input.json> <output.json> \"<T0>\"\n");
    exit(1);
}

[, $input, $output, $t0] = $argv;

$invoices = json_decode((string) file_get_contents($input), true, 512, JSON_THROW_ON_ERROR);
$rows = (new Inv_CutoffDatasetBuilder(new Inv_CutoffConfig($t0)))->build($invoices);

file_put_contents($output, json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

echo 'Dau vao: ' . count($invoices) . ', dau ra: ' . count($rows) . PHP_EOL;
