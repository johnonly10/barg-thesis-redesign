<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Needed once on every installation that already has reservations. Running it again does no harm.
 */
class MoveDocumentsToPrivateStorage extends Command
{
    protected $signature = 'documents:make-private';

    protected $description = 'Move the documents of customers out of the public folder';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');
        $moved = 0;
        $failed = 0;

        foreach (['qualifications', 'discount_proofs'] as $folder) {
            foreach ($public->allFiles($folder) as $path) {
                // The public copy is only removed once the private one is complete.
                $copied = ! $private->exists($path)
                    && $private->writeStream($path, $public->readStream($path))
                    && $private->size($path) === $public->size($path);

                if ($copied && $public->delete($path)) {
                    $moved++;
                } else {
                    $failed++;
                    $this->error("Not moved: $path");
                }
            }
        }

        $this->info("$moved documents moved to private storage.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
