<?php

namespace Modules\AI\Services\Inv_Extraction;

use RuntimeException;

class Inv_OcrExtractor
{
    private string $tesseractPath;

    public function __construct(
        string $tesseractPath = 'C:\Program Files\Tesseract-OCR\tesseract.exe'
    ) {
        $this->tesseractPath = $tesseractPath;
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

        if (!is_file($this->tesseractPath)) {
            throw new RuntimeException('Tesseract executable was not found.');
        }

        $command = sprintf(
            '%s %s stdout -l vie+eng tsv 2>&1',
            escapeshellarg($this->tesseractPath),
            escapeshellarg($imagePath)
        );

        $output = [];
        $exitCode = 0;

        exec($command, $output, $exitCode);

        if ($exitCode !== 0) {
            throw new RuntimeException('OCR processing failed.');
        }

        $tsv = implode("\n", $output);
        $rows = preg_split('/\r\n|\r|\n/', $tsv);

        if (!$rows || count($rows) < 2) {
            throw new RuntimeException('OCR returned empty TSV data.');
        }

        $tokens = [];

        foreach (array_slice($rows, 1) as $row) {
            $columns = str_getcsv($row, "\t");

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