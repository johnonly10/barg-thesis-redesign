<?php

namespace App\Services\Admin;

use App\Models\Slide;
use App\Services\Shared\FileUploadService;
use Illuminate\Http\UploadedFile;

class SlideService
{
    private const FOLDER = 'uploads/slides';

    public function __construct(private FileUploadService $uploads) {}

    public function save(Slide $slide, array $data, ?UploadedFile $image): Slide
    {
        $slide->tagline = $data['tagline'];
        $slide->title = $data['title'];
        $slide->subtitle = $data['subtitle'];
        $slide->link = $data['link'];
        $slide->status = $data['status'];

        if ($image) {
            $this->uploads->deletePublicFile(self::FOLDER, $slide->image);
            $slide->image = $this->uploads->storeImage($image, [
                ['path' => public_path(self::FOLDER), 'cover' => [1920, 1080, 'top'], 'resize' => [1920, 1080]],
            ]);
        }

        $slide->save();

        return $slide;
    }

    public function delete(Slide $slide): void
    {
        $this->uploads->deletePublicFile(self::FOLDER, $slide->image);
        $slide->delete();
    }
}
