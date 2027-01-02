<?php

namespace Modules\AI\Services\Inv_Extraction;

use Illuminate\Support\Facades\Process;
use RuntimeException;
use DOMDocument;
use DOMXPath;

class Inv_PdfTextExtractor
{
    public function extract(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException('PDF file does not exist or is not readable.');
        }

        $result = Process::timeout(90)->run([
            'pdftotext',
            '-bbox-layout',
            '-enc',
            'UTF-8',
            $path,
            '-',
        ]);

        if (!$result->successful()) {
            throw new RuntimeException('Could not extract text from PDF.');
        }

        $xml = $result->output();

        if (trim($xml) === '') {
            throw new RuntimeException('PDF extraction returned empty output.');
        }

        $dom = new DOMDocument();

        if (!@$dom->loadXML($xml, LIBXML_NONET)) {
            throw new RuntimeException('Invalid PDF extraction XML.');
        }

        $xpath = new DOMXPath($dom);
        $pages = [];

        foreach ($xpath->query('//*[local-name()="page"]') as $pageIndex => $page) {
            $width = (float) $page->getAttribute('width');
            $height = (float) $page->getAttribute('height');
            if (
                    !is_finite($width) ||
                    !is_finite($height) ||
                    $width <= 0 ||
                    $height <= 0
                ) {
                    continue;
                }

            $tokens = [];
            $lines = [];

            foreach ($xpath->query('.//*[local-name()="block"]', $page) as $blockIndex => $block) {
                foreach ($xpath->query('./*[local-name()="line"]', $block) as $lineIndex => $line) {
                    $lineWords = [];

                    foreach ($xpath->query('./*[local-name()="word"]', $line) as $wordIndex => $word) {
                        $text = trim($word->textContent);

                        if ($text === '') {
                            continue;
                        }

                        $xMin = (float) $word->getAttribute('xMin');
                        $yMin = (float) $word->getAttribute('yMin');
                        $xMax = (float) $word->getAttribute('xMax');
                        $yMax = (float) $word->getAttribute('yMax');

                      if (
                            !is_finite($xMin) ||
                            !is_finite($yMin) ||
                            !is_finite($xMax) ||
                            !is_finite($yMax) ||
                            $xMin < 0 ||
                            $yMin < 0 ||
                            $xMin > $xMax ||
                            $yMin > $yMax ||
                            $xMax > $width ||
                            $yMax > $height
                        ) {
                            continue;
                        }

                        $tokens[] = [
                            'text' => $text,
                            'bbox' => [
                                'xMin' => $xMin,
                                'yMin' => $yMin,
                                'xMax' => $xMax,
                                'yMax' => $yMax,
                            ],
                            'block_index' => $blockIndex,
                            'line_index' => $lineIndex,
                            'word_index' => $wordIndex,
                        ];

                        $lineWords[] = $text;
                    }

                    if ($lineWords) {
                        $lines[] = implode(' ', $lineWords);
                    }
                }
            }

            $pages[] = [
                'page' => $pageIndex + 1,
                'width' => $width,
                'height' => $height,
                'text' => implode("\n", $lines),
                'tokens' => $tokens,
            ];
        }

        return $pages;
    }
}