<?php

// Cách chạy: php Inv_extract.php <file.pdf|png|jpg> <output.json>

foreach (['CommandRunner', 'PdfTextExtractor', 'OcrExtractor', 'DocumentExtractor'] as $class) {
    require_once __DIR__ . "/Inv_$class.php";
}

if ($argc !== 3) {
    fwrite(STDERR, "Cach dung: php Inv_extract.php <file> <output.json>\n");
    exit(1);
}

$pages = (new Modules\AI\Services\Inv_Extraction\Inv_DocumentExtractor())->extract($argv[1]);

file_put_contents($argv[2], json_encode($pages, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

foreach ($pages as $page) {
    echo "Trang {$page['page']}: {$page['source']}, " . count($page['tokens']) . " token\n";
}
