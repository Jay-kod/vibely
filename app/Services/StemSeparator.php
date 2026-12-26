<?php

namespace App\Services;

interface StemSeparator
{
    /**
     * @return array<string, string> Stem names mapped to absolute output paths.
     */
    public function separate(string $inputPath, string $outputDirectory): array;
}
