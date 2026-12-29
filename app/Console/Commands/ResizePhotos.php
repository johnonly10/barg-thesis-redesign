<?php

namespace App\Console\Commands;

use App\Services\Shared\PhotoCopyService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ResizePhotos extends Command
{
    protected $signature = 'photos:resize';

    protected $aliases = ['products:resize-photos'];

    protected $description = 'Create the small copies of product and category photos that do not have them yet';

    public function handle(PhotoCopyService $photos): int
    {
        // A photo of a phone needs about 50 MB while it is open.
        ini_set('memory_limit', '512M');

        $failed = 0;

        foreach (['product' => PhotoCopyService::PRODUCTS, 'category' => PhotoCopyService::CATEGORIES] as $kind => $folder) {
            $files = File::isDirectory(public_path($folder)) ? File::files(public_path($folder)) : [];
            $files = array_filter($files, fn ($file) => in_array(strtolower($file->getExtension()), ['jpg', 'jpeg', 'png', 'webp']));
            $created = 0;

            foreach ($files as $file) {
                try {
                    $created += (int) $photos->createMissingCopies($folder, $file->getFilename());
                } catch (\Throwable $e) {
                    $failed++;
                    $this->error("{$file->getFilename()}: {$e->getMessage()}");
                }
            }

            $this->info("Small copies created for $created of " . count($files) . " $kind photos.");
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
