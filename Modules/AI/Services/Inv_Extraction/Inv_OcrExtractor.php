<?php

namespace Modules\AI\Services\Inv_Extraction;

use RuntimeException;

class Inv_OcrExtractor
{
    private string $tesseractPath;

    /** Mặc định tìm "tesseract" trong PATH; có thể đổi bằng biến môi trường INV_TESSERACT_PATH. */
    public function __construct(?string $tesseractPath = null)
    {
        $this->tesseractPath = $tesseractPath ?? (getenv('INV_TESSERACT_PATH') ?: 'tesseract');
    }

    public function extract(string $imagePath): array
    {
        if (!is_file($imagePath) || !is_readable($imagePath)) {
            throw new RuntimeException('Image file does not exist or is not readable.');
        }

        $imageSize = getimagesize($imagePath);

        if ($imageSize === false) {
            throw new RuntimeException('Could not read image dimensions.');
        }

        $imageWidth = (int) $imageSize[0];
        $imageHeight = (int) $imageSize[1];

        // --psm 1: tự phát hiện hướng trang (cần dữ liệu osd) để đọc được bản scan bị xoay.
        $tsv = Inv_CommandRunner::run(
            [$this->tesseractPath, $imagePath, 'stdout', '-l', 'vie+eng', '--psm', '1', 'tsv']
        );
        $rows = preg_split('/\r\n|\r|\n/', $tsv);

        if (!$rows || count($rows) < 2) {
            throw new RuntimeException('OCR returned empty TSV data.');
        }

        $tokens = [];

        foreach (array_slice($rows, 1) as $row) {
            $columns = explode("\t", $row);

            if (count($columns) < 12) {
                continue;
            }

            if ((int) $columns[0] !== 5) {
                continue;
            }

            $text = trim($columns[11]);

            if ($text === '') {
                continue;
            }

            $left = (int) $columns[6];
            $top = (int) $columns[7];
            $width = (int) $columns[8];
            $height = (int) $columns[9];
            $confidence = (float) $columns[10];

            if (
                $left < 0 ||
                $top < 0 ||
                $width <= 0 ||
                $height <= 0 ||
                ($left + $width) > $imageWidth ||
                ($top + $height) > $imageHeight
            ) {
                continue;
            }

            $tokens[] = [
                'text' => $text,
                'bbox' => [
                    'xMin' => $left,
                    'yMin' => $top,
                    'xMax' => $left + $width,
                    'yMax' => $top + $height,
            ],
                'confidence' => $confidence,
            ];
        }

           return [
                [
                    'page' => 1,
                    'width' => $imageWidth,
                    'height' => $imageHeight,
                    'text' => implode(' ', array_column($tokens, 'text')),
                    'tokens' => $tokens,
                ],
            ];
    }
}
