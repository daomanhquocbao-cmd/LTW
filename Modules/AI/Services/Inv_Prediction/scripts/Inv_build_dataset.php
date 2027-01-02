
<?php

/**
 * W2-E1: Build dataset at cutoff T0
 *
 * Mục tiêu:
 * - Đọc dữ liệu hóa đơn từ CSV.
 * - Chỉ giữ bản ghi có thời điểm sẵn có <= T0.
 * - Không đưa các cột chứa thông tin tương lai vào feature.
 * - Xuất dataset sau khi xử lý.
 *
 * Lưu ý:
 * Đây là khung tổng quát. Cần cấu hình lại tên cột
 * sau khi nhóm chốt dataset.
 */

declare(strict_types=1);

// ========================================
// 1. CONFIGURATION
// ========================================

// Đường dẫn dữ liệu đầu vào
$inputFile = __DIR__ . '/../data/raw/invoices.csv';

// Đường dẫn dữ liệu đầu ra
$outputFile = __DIR__ . '/../data/processed/invoices_cutoff.csv';

// Mốc cutoff T0 (ví dụ minh họa, cần thay đổi)
$cutoffDate = '2026-12-31 23:59:59';

// Tên cột thể hiện thời điểm dữ liệu đã sẵn có
$availableAtColumn = 'available_at';

// Các cột không được sử dụng làm feature
// Cần đối chiếu lại khi có dataset chính thức.
$forbiddenColumns = [
    'payment_date',
    'clear_date',
    'actual_payment_status',
    'days_late',
];

// ========================================
// 2. VALIDATE CONFIGURATION
// ========================================

try {
    $cutoff = new DateTimeImmutable($cutoffDate);
} catch (Exception $e) {
    exit("ERROR: Cutoff date không hợp lệ.\n");
}

if (!file_exists($inputFile)) {
    exit("ERROR: Không tìm thấy file đầu vào: {$inputFile}\n");
}

$input = fopen($inputFile, 'r');

if ($input === false) {
    exit("ERROR: Không thể mở file đầu vào.\n");
}

$header = fgetcsv($input);

if ($header === false) {
    fclose($input);
    exit("ERROR: File CSV rỗng hoặc không có header.\n");
}

$header = array_map('trim', $header);

if (count($header) !== count(array_unique($header))) {
    fclose($input);
    exit("ERROR: CSV có tên cột bị trùng.\n");
}

if (!in_array($availableAtColumn, $header, true)) {
    fclose($input);
    exit(
        "ERROR: Không tìm thấy cột thời điểm sẵn có: "
        . $availableAtColumn . "\n"
    );
}

// ========================================
// 3. SELECT ALLOWED FEATURES
// ========================================

$allowedColumns = array_values(
    array_filter(
        $header,
        fn($column) => !in_array(
            $column,
            $forbiddenColumns,
            true
        )
    )
);

// ========================================
// 4. PREPARE OUTPUT
// ========================================

$outputDirectory = dirname($outputFile);

if (!is_dir($outputDirectory)) {
    mkdir($outputDirectory, 0777, true);
}

$output = fopen($outputFile, 'w');

if ($output === false) {
    fclose($input);
    exit("ERROR: Không thể tạo file đầu ra.\n");
}

fputcsv($output, $allowedColumns);

// ========================================
// 5. FILTER RECORDS BY CUTOFF
// ========================================

$totalRows = 0;
$keptRows = 0;
$excludedRows = 0;

while (($row = fgetcsv($input)) !== false) {

    $totalRows++;

    if (count($row) !== count($header)) {
        $excludedRows++;
        continue;
    }

    $record = array_combine($header, $row);

    $availableAt = trim(
        (string) $record[$availableAtColumn]
    );

    if ($availableAt === '') {
        $excludedRows++;
        continue;
    }

    try {
        $availableAtDate = new DateTimeImmutable($availableAt);
    } catch (Exception $e) {
        $excludedRows++;
        continue;
    }

    // Chỉ giữ dữ liệu có sẵn tại hoặc trước cutoff T0
    if ($availableAtDate > $cutoff) {
        $excludedRows++;
        continue;
    }

    $outputRow = [];

    foreach ($allowedColumns as $column) {
        $outputRow[] = $record[$column];
    }

    fputcsv($output, $outputRow);

    $keptRows++;
}

// ========================================
// 6. CLOSE FILES
// ========================================

fclose($input);
fclose($output);

// ========================================
// 7. PRINT BUILD SUMMARY
// ========================================

echo "====================================\n";
echo "W2-E1 DATASET BUILD SUMMARY\n";
echo "====================================\n";

echo "Cutoff T0: {$cutoffDate}\n";
echo "Total rows: {$totalRows}\n";
echo "Kept rows: {$keptRows}\n";
echo "Excluded rows: {$excludedRows}\n";
echo "Output: {$outputFile}\n";

echo "====================================\n";
echo "Dataset build completed.\n";
