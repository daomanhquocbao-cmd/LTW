<?php

// Cách chạy (trong container app): php Modules/Invoicing/Tests/inv_extraction_verify.php

foreach (['CommandRunner', 'PdfTextExtractor', 'OcrExtractor', 'DocumentExtractor'] as $class) {
    require_once __DIR__ . "/../../AI/Services/Inv_Extraction/Inv_$class.php";
}

$extractor = new Modules\AI\Services\Inv_Extraction\Inv_DocumentExtractor();
$cases = ['text.pdf' => 'text_layer', 'scan.pdf' => 'ocr', 'image.png' => 'ocr', 'image_rotated.png' => 'ocr'];
$failed = 0;

foreach ($cases as $file => $source) {
    try {
        $page = $extractor->extract(__DIR__ . "/fixtures/extraction/$file")[0];
        $words = array_column($page['tokens'], 'text');
        $inside = array_filter($page['tokens'], fn ($t) => $t['bbox']['xMin'] >= 0 && $t['bbox']['yMin'] >= 0
            && $t['bbox']['xMax'] <= $page['width'] && $t['bbox']['yMax'] <= $page['height']);
        $ok = $page['source'] === $source && in_array('INV-0001', $words, true)
            && in_array('660000', $words, true) && count($inside) === count($words);
        echo ($ok ? 'PASS ' : 'FAIL ') . "$file ({$page['source']}, " . count($words) . " token)\n";
    } catch (Throwable $e) {
        $ok = false;
        echo "FAIL $file: {$e->getMessage()}\n";
    }
    $failed += $ok ? 0 : 1;
}

exit($failed === 0 ? 0 : 1);
