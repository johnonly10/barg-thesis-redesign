<?php

namespace App\Services\Shared;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Central place for every image the application stores or removes.
 */
class FileUploadService
{
    public function __construct(private ImageProcessor $imageProcessor) {}

    /**
     * Process an image into one or more folders and return the generated file name.
     *
     * @param  array  $variants  see ImageProcessor::process()
     */
    public function storeImage(UploadedFile $image, array $variants, ?string $fileName = null): string
    {
        $fileName ??= now()->timestamp . '.' . $image->extension();

        $this->imageProcessor->process($image, $fileName, $variants);

        return $fileName;
    }

    /**
     * Remove a file from the public folder, together with its copies in the related folders.
     */
    public function deletePublicFile(string $folder, ?string $fileName, array $relatedFolders = []): void
    {
        if (empty($fileName) || ! File::exists(public_path("$folder/$fileName"))) {
            return;
        }

        foreach ([$folder, ...$relatedFolders] as $path) {
            File::delete(public_path("$path/$fileName"));
        }
    }

    /**
     * Replace the profile image of a user and return the stored path.
     */
    public function replaceProfileImage(User $user, UploadedFile $image): string
    {
        $this->deleteStoredFile($user->profile_image);

        $path = $image->store('profile_images', 'public');
        $user->update(['profile_image' => $path]);

        return $path;
    }

    /**
     * Returns false when the user has no stored profile image.
     */
    public function deleteProfileImage(User $user): bool
    {
        if (! $this->deleteStoredFile($user->profile_image)) {
            return false;
        }

        return $user->update(['profile_image' => null]);
    }

    /**
     * Delete a file from the public storage disk if it exists.
     */
    public function deleteStoredFile(?string $path): bool
    {
        if (! $path || ! Storage::disk('public')->exists($path)) {
            return false;
        }

        return Storage::disk('public')->delete($path);
    }
}
