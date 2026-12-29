<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Services\Shared\PhotoCopyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PhotoCopyTest extends TestCase
{
    use RefreshDatabase;

    private string $public;

    protected function setUp(): void
    {
        parent::setUp();

        // Never the real photos
        $this->public = sys_get_temp_dir() . '/barg-photos-' . uniqid();
        $this->app->usePublicPath($this->public);
        File::ensureDirectoryExists($this->public . '/uploads/products/thumbnails');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->public);
        parent::tearDown();
    }

    private function photo(string $name, int $width, int $height): string
    {
        $path = public_path("uploads/products/$name");
        $file = UploadedFile::fake()->image($name, $width, $height);
        File::copy($file->getRealPath(), $path);

        return $path;
    }

    public function test_small_copies_are_created_and_the_photo_is_kept(): void
    {
        $photo = $this->photo('large.jpg', 1600, 1200);
        File::copy($photo, public_path('uploads/products/thumbnails/large.jpg'));
        $this->photo('own.png', 1000, 1000);
        File::put(public_path('uploads/products/thumbnails/own.png'), 'made by hand');
        $hash = hash_file('sha256', $photo);

        $this->artisan('photos:resize')->assertSuccessful();

        $this->assertSame($hash, hash_file('sha256', $photo));
        $this->assertSame([800, 600], array_slice(getimagesize(public_path('uploads/products/display/large.jpg.webp')), 0, 2));
        $this->assertSame([300, 225], array_slice(getimagesize(public_path('uploads/products/thumbnails/large.jpg')), 0, 2));
        $this->assertSame('made by hand', File::get(public_path('uploads/products/thumbnails/own.png')));
        $this->artisan('photos:resize')->expectsOutput('Small copies created for 0 of 2 product photos.')->assertSuccessful();
    }

    public function test_the_shop_uses_the_small_copy_or_else_the_photo(): void
    {
        $this->photo('large.jpg', 1600, 1200);
        $this->assertStringEndsWith('/uploads/products/large.jpg', PhotoCopyService::url(PhotoCopyService::PRODUCTS, 'large.jpg'));

        $this->artisan('photos:resize');
        $this->assertStringEndsWith('/uploads/products/display/large.jpg.webp', PhotoCopyService::url(PhotoCopyService::PRODUCTS, 'large.jpg'));
    }

    public function test_category_photos_get_a_small_copy_too(): void
    {
        File::ensureDirectoryExists(public_path('uploads/categories'));
        $file = UploadedFile::fake()->image('mugs.jpg', 1600, 1200);
        File::copy($file->getRealPath(), public_path('uploads/categories/mugs.jpg'));
        $category = Category::create(['name' => 'Mugs', 'slug' => 'mugs', 'image' => 'mugs.jpg']);

        $this->assertStringEndsWith('/uploads/categories/mugs.jpg', $category->imageUrl());
        $this->artisan('photos:resize')->assertSuccessful();
        $this->assertStringEndsWith('/uploads/categories/display/mugs.jpg.webp', $category->imageUrl());

        $this->actingAs($this->admin())->post(route('admin.category.store'), ['name' => 'Bags', 'image' => UploadedFile::fake()->image('bags.jpg', 900, 900)])
            ->assertSessionHasNoErrors();
        $this->assertStringEndsWith('.webp', Category::where('name', 'Bags')->sole()->imageUrl());
    }

    public function test_a_new_product_gets_its_small_copy(): void
    {
        $category = Category::create(['name' => 'Accessories', 'slug' => 'accessories']);

        $this->actingAs($this->admin())->post(route('admin.product.store'), [
            'name' => 'Umbrella', 'short_description' => 'Green', 'description' => 'Green umbrella', 'price' => 220, 'quantity' => 5, 'reorder_quantity' => 1,
            'featured' => 0, 'sex' => 'all', 'category_id' => $category->id, 'image' => UploadedFile::fake()->image('umbrella.jpg', 1200, 1200),
        ])->assertSessionHasNoErrors();

        $this->assertFileExists(public_path('uploads/products/display/' . Product::sole()->image . '.webp'));
    }
}
