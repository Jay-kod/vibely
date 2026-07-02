<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

class StemController extends Controller
{
    /**
     * Split audio into stems using local Spleeter installation.
     * Returns base64-encoded WAV files for each stem.
     */
    public function split(Request $request)
    {
        $request->validate([
            'audio_data' => 'required|string', // base64 data URI
        ]);

        // Check that python and spleeter are available
        $pythonCheck = $this->findPython();
        if (!$pythonCheck) {
            return response()->json([
                'error' => 'Python is not installed on this server. Please install Python 3.8+ and Spleeter to use AI stem separation.',
            ], 400);
        }

        $spleeterCheck = $this->checkSpleeter($pythonCheck);
        if (!$spleeterCheck) {
            return response()->json([
                'error' => 'Spleeter is not installed. Run: pip install spleeter',
            ], 400);
        }

        $tempDir = storage_path('app/temp/stems/' . Str::uuid());

        try {
            // Create temp directory
            if (!is_dir($tempDir)) {
                mkdir($tempDir, 0755, true);
            }

            // Decode and save the audio file
            $audioData = $request->audio_data;
            
            // Strip data URI prefix if present
            if (str_contains($audioData, ',')) {
                $audioData = substr($audioData, strpos($audioData, ',') + 1);
            }
            
            $audioBytes = base64_decode($audioData);
            if ($audioBytes === false) {
                return response()->json(['error' => 'Invalid audio data provided.'], 400);
            }

            $inputFile = $tempDir . '/input.wav';
            file_put_contents($inputFile, $audioBytes);

            // Run Spleeter
            $outputDir = $tempDir . '/output';
            mkdir($outputDir, 0755, true);

            $command = sprintf(
                '%s -m spleeter separate -p spleeter:4stems -o %s %s',
                escapeshellarg($pythonCheck),
                escapeshellarg($outputDir),
                escapeshellarg($inputFile)
            );

            Log::info('Running Spleeter command', ['command' => $command]);

            $result = Process::timeout(120)->run($command);

            if ($result->failed()) {
                Log::error('Spleeter failed', [
                    'exit_code' => $result->exitCode(),
                    'output' => $result->output(),
                    'error' => $result->errorOutput(),
                ]);
                return response()->json([
                    'error' => 'Stem separation failed: ' . ($result->errorOutput() ?: $result->output()),
                ], 500);
            }

            // Spleeter outputs to: {outputDir}/input/{stem}.wav
            $stemDir = $outputDir . '/input';
            
            if (!is_dir($stemDir)) {
                // Sometimes spleeter names the folder differently
                $dirs = glob($outputDir . '/*', GLOB_ONLYDIR);
                $stemDir = $dirs[0] ?? $stemDir;
            }

            $stemFiles = ['vocals', 'bass', 'drums', 'other'];
            $stems = [];

            foreach ($stemFiles as $stem) {
                $stemPath = $stemDir . '/' . $stem . '.wav';
                if (file_exists($stemPath)) {
                    $stems[$stem] = 'data:audio/wav;base64,' . base64_encode(file_get_contents($stemPath));
                } else {
                    Log::warning("Stem file not found: {$stemPath}");
                }
            }

            if (empty($stems)) {
                return response()->json([
                    'error' => 'Stem separation completed but no output files were found.',
                ], 500);
            }

            return response()->json([
                'status' => 'succeeded',
                'stems' => $stems,
            ]);

        } catch (\Exception $e) {
            Log::error('Stem Split Exception', ['message' => $e->getMessage()]);
            return response()->json(['error' => $e->getMessage()], 500);
        } finally {
            // Clean up temp files
            $this->deleteDirectory($tempDir);
        }
    }

    /**
     * Find a working Python executable.
     */
    private function findPython(): ?string
    {
        $candidates = PHP_OS_FAMILY === 'Windows'
            ? ['python', 'python3', 'py']
            : ['python3', 'python'];

        foreach ($candidates as $cmd) {
            try {
                $result = Process::timeout(5)->run(escapeshellarg($cmd) . ' --version');
                if ($result->successful()) {
                    return $cmd;
                }
            } catch (\Exception $e) {
                continue;
            }
        }

        return null;
    }

    /**
     * Check if Spleeter is installed.
     */
    private function checkSpleeter(string $python): bool
    {
        try {
            $result = Process::timeout(10)->run(
                escapeshellarg($python) . ' -m spleeter --help'
            );
            return $result->successful();
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Recursively delete a directory.
     */
    private function deleteDirectory(string $dir): void
    {
        if (!is_dir($dir)) return;

        $items = scandir($dir);
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') continue;
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            is_dir($path) ? $this->deleteDirectory($path) : unlink($path);
        }
        rmdir($dir);
    }
}
