<?php

namespace Modules\AI\Services\Inv_Extraction;

use RuntimeException;

/**
 * Điểm vào chung: ảnh -> OCR; PDF có lớp chữ -> pdftotext; trang PDF scan -> đổi ra ảnh rồi OCR.
 * Tọa độ gốc ở góc trên trái. Ảnh: đơn vị px. PDF: đơn vị pt (1/72 inch).
 */
class Inv_DocumentExtractor
{
    private const DPI = 300;
    private const MIN_TEXT_WORDS = 10; // ít hơn số này thì coi là trang scan
    private const MAX_PAGES = 20;

    public function __construct(
        private Inv_PdfTextExtractor $pdf = new Inv_PdfTextExtractor(),
        private Inv_OcrExtractor $ocr = new Inv_OcrExtractor()
    ) {
    }

    public function extract(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException('Document does not exist or is not readable.');
        }

        // Kiểm tra theo nội dung file, không tin phần mở rộng.
        $head = (string) file_get_contents($path, false, null, 0, 8);

        if (str_starts_with($head, '%PDF-')) {
            return $this->extractPdf($path);
        }

        if (str_starts_with($head, "\x89PNG") || str_starts_with($head, "\xFF\xD8\xFF")) {
            $page = $this->ocr->extract($path)[0];

            return [$page + ['source' => 'ocr', 'unit' => 'px']];
        }

        throw new RuntimeException('Only PDF, PNG and JPG are supported.');
    }

    private function extractPdf(string $path): array
    {
        $pages = $this->pdf->extract($path);

        if (count($pages) > self::MAX_PAGES) {
            throw new RuntimeException('PDF has too many pages.');
        }

        foreach ($pages as $i => $page) {
            $pages[$i] = count($page['tokens']) >= self::MIN_TEXT_WORDS
                ? $page + ['source' => 'text_layer', 'unit' => 'pt']
                : $this->ocrPdfPage($path, $page);
        }

        return $pages;
    }

    private function ocrPdfPage(string $path, array $page): array
    {
        $prefix = sys_get_temp_dir() . '/inv_page_' . bin2hex(random_bytes(8));
        $number = (string) $page['page'];

        try {
            Inv_CommandRunner::run(
                ['pdftoppm', '-f', $number, '-l', $number, '-r', (string) self::DPI, '-png', '-singlefile', $path, $prefix]
            );
            $result = $this->ocr->extract($prefix . '.png')[0];
        } finally {
            @unlink($prefix . '.png');
        }

        // Đổi pixel về point để cùng hệ tọa độ với trang có lớp chữ.
        $scale = 72 / self::DPI;
        foreach ($result['tokens'] as $i => $token) {
            $result['tokens'][$i]['bbox'] = array_map(fn ($v) => round($v * $scale, 2), $token['bbox']);
        }

        return array_merge($result, [
            'page' => $page['page'],
            'width' => $page['width'],
            'height' => $page['height'],
            'source' => 'ocr',
            'unit' => 'pt',
        ]);
    }
}
