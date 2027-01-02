<?php

// Cách chạy: php Inv_CheckLeakage.php train.json test.json report.json
// Mã thoát: 0 = đạt, 1 = phát hiện rò rỉ, 2 = sai cách dùng hoặc không đọc được file.

use Modules\AI\Services\Inv_Prediction\Inv_LeakageChecker;

require_once __DIR__ . '/Inv_CutoffConfig.php';
require_once __DIR__ . '/Inv_LeakageChecker.php';

if ($argc !== 4) {
    fwrite(STDERR, "Cach dung: php Inv_CheckLeakage.php <train.json> <test.json> <report.json>\n");
    exit(2);
}

$read = function (string $path): array {
    $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
    if (!is_array($data)) {
        fwrite(STDERR, "Khong doc duoc JSON: $path\n");
        exit(2);
    }

    return $data;
};

$report = (new Inv_LeakageChecker())->report($read($argv[1]), $read($argv[2]));
file_put_contents($argv[3], json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

echo "Train: {$report['train_rows']}, test: {$report['test_rows']}, loi: {$report['errors']}, canh bao: {$report['warnings']}\n";
echo $report['passed'] ? "DAT\n" : "KHONG DAT\n";
exit($report['passed'] ? 0 : 1);
