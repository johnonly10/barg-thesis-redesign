<?php

namespace App\Services\Shared;

use Illuminate\Support\Facades\File;
use Intervention\Image\Laravel\Facades\Image;

/**
 * Small copies of the product and category photos, so that the pages do not load the full files.
 * The photo itself is never changed.
 */
class PhotoCopyService
{
    public const PRODUCTS = 'uploads/products';

    public const PRODUCT_THUMBNAILS = 'uploads/products/thumbnails';

    public const CATEGORIES = 'uploads/categories';

    private const DISPLAY_SIZE = 800;

    private const THUMBNAIL_SIZE = 300;

    /** Address of the display copy, or of the photo itself when there is no copy. */
    public static function url(string $folder, ?string $name): string
    {
        $copy = self::displayPath($folder, (string) $name);

        return asset($name && File::exists(public_path($copy)) ? $copy : "$folder/$name");
    }

    public function createDisplayCopy(string $folder, string $name): void
    {
        File::ensureDirectoryExists(public_path("$folder/display"));

        Image::read(public_path("$folder/$name"))
            ->scaleDown(self::DISPLAY_SIZE, self::DISPLAY_SIZE)
            ->toWebp(80)
            ->save(public_path(self::displayPath($folder, $name)));
    }

    public function deleteDisplayCopy(string $folder, ?string $name): void
    {
        if ($name) {
            File::delete(public_path(self::displayPath($folder, $name)));
        }
    }

    /**
     * Create the copies a photo does not have yet.
     *
     * @return bool whether anything was created
     */
    public function createMissingCopies(string $folder, string $name): bool
    {
        $needsDisplay = ! File::exists(public_path(self::displayPath($folder, $name)));
        $needsThumbnail = $folder === self::PRODUCTS && $this->needsThumbnail($name);

        if ($needsDisplay) {
            $this->createDisplayCopy($folder, $name);
        }

        if ($needsThumbnail) {
            $this->createThumbnail($name);
        }

        return $needsDisplay || $needsThumbnail;
    }

    private static function displayPath(string $folder, string $name): string
    {
        return "$folder/display/$name.webp";
    }

    private function createThumbnail(string $name): void
    {
        File::ensureDirectoryExists(public_path(self::PRODUCT_THUMBNAILS));

        $image = Image::read(public_path(self::PRODUCTS . "/$name"));
        $type = $image->origin()->mediaType();
        $image->scaleDown(self::THUMBNAIL_SIZE, self::THUMBNAIL_SIZE);

        // Thumbnails keep their name, so they keep their file type as well.
        ($type === 'image/jpeg' ? $image->toJpeg(80) : $image->encodeByMediaType($type))
            ->save(public_path(self::PRODUCT_THUMBNAILS . "/$name"));
    }

    /** A thumbnail is only replaced when it is an exact copy of a photo that is larger than a thumbnail. */
    private function needsThumbnail(string $name): bool
    {
        $photo = public_path(self::PRODUCTS . "/$name");
        $thumbnail = public_path(self::PRODUCT_THUMBNAILS . "/$name");

        if (! File::exists($thumbnail)) {
            return true;
        }

        [$width, $height] = getimagesize($photo);

        return max($width, $height) > self::THUMBNAIL_SIZE
            && File::size($photo) === File::size($thumbnail)
            && hash_file('sha256', $photo) === hash_file('sha256', $thumbnail);
    }
}
