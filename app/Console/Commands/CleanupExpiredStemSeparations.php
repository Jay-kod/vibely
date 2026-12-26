<?php

namespace App\Console\Commands;

use App\Models\StemSeparation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanupExpiredStemSeparations extends Command
{
    protected $signature = 'stems:cleanup-expired';

    protected $description = 'Remove expired stem-separation files and records.';

    public function handle(): int
    {
        StemSeparation::query()
            ->where('expires_at', '<=', now())
            ->chunkById(100, function ($separations): void {
                foreach ($separations as $separation) {
                    Storage::disk('local')->deleteDirectory('stem-jobs/' . $separation->id);
                    $separation->delete();
                }
            });

        return self::SUCCESS;
    }
}
