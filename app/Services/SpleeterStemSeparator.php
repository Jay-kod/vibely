<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;
use RuntimeException;

class SpleeterStemSeparator implements StemSeparator
{
    public function separate(string $inputPath, string $outputDirectory): array
    {
        if (!is_dir($outputDirectory) && !mkdir($outputDirectory, 0750, true) && !is_dir($outputDirectory)) {
            throw new RuntimeException('Unable to prepare stem output directory.');
        }

        $python = config('services.spleeter.python_binary', 'python3');
        $result = Process::timeout(150)->run([
            $python,
            '-m',
            'spleeter',
            'separate',
            '-p',
            'spleeter:4stems',
            '-o',
            $outputDirectory,
            $inputPath,
        ]);

        if ($result->failed()) {
            throw new RuntimeException('Spleeter exited unsuccessfully.');
        }

        $stemDirectory = $outputDirectory . DIRECTORY_SEPARATOR . pathinfo($inputPath, PATHINFO_FILENAME);
        $stems = [];
        foreach (['vocals', 'bass', 'drums', 'other'] as $stem) {
            $path = $stemDirectory . DIRECTORY_SEPARATOR . $stem . '.wav';
            if (is_file($path)) {
                $stems[$stem] = $path;
            }
        }

        if (!$stems) {
            throw new RuntimeException('Spleeter produced no stem files.');
        }

        return $stems;
    }
}
