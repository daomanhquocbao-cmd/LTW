<?php

namespace Modules\AI\Services\Inv_Extraction;

use RuntimeException;

/** Chạy công cụ nội bộ (tesseract, pdftotext, pdftoppm), không qua shell, có timeout. */
class Inv_CommandRunner
{
    public static function run(array $command, int $timeout = 90): string
    {
        $out = tempnam(sys_get_temp_dir(), 'inv_out_');
        $err = tempnam(sys_get_temp_dir(), 'inv_err_');

        try {
            $process = proc_open($command, [1 => ['file', $out, 'w'], 2 => ['file', $err, 'w']], $pipes);
            if ($process === false) {
                throw new RuntimeException("Could not start {$command[0]}.");
            }

            $deadline = microtime(true) + $timeout;
            while (($status = proc_get_status($process))['running']) {
                if (microtime(true) > $deadline) {
                    proc_terminate($process, 9);
                    proc_close($process);
                    throw new RuntimeException("{$command[0]} timed out.");
                }
                usleep(20000);
            }
            proc_close($process);

            if ($status['exitcode'] !== 0) {
                throw new RuntimeException("{$command[0]} failed (exit {$status['exitcode']}).");
            }

            return (string) file_get_contents($out);
        } finally {
            @unlink($out);
            @unlink($err);
        }
    }
}
