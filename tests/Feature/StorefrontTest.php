<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Facility;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $user = $this->admin();
        $category = Category::create(['name' => 'Accessories', 'slug' => 'accessories']);

        foreach (['Umbrella' => 5, 'Keychain' => 0] as $name => $quantity) {
            Product::create([
                'name' => $name,
                'slug' => strtolower($name),
                'short_description' => "A nice $name",
                'description' => 'Green',
                'price' => 220,
                'quantity' => $quantity,
                'featured' => 1,
                'category_id' => $category->id,
            ]);
        }

        foreach (['Rolle Hall' => 0, 'Old Hall' => 1] as $name => $archived) {
            Facility::forceCreate([
                'name' => $name,
                'slug' => str($name)->slug(),
                'facility_type' => 'whole_place',
                'description' => 'For events',
                'rules_and_regulations' => 'None',
                'requirements' => 'facilities/requirements.pdf',
                'image' => 'facilities/hall.png',
                'archived' => $archived,
                'created_by' => $user->id,
            ]);
        }
    }

    public function test_the_homepage_shows_only_facilities_that_are_in_use(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Rolle Hall')
            ->assertSee(route('user.facilities.details', 'rolle-hall'))
            ->assertDontSee('Old Hall');
    }

    public function test_the_homepage_forms_lead_to_the_facility_and_shop_lists(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('action="' . route('user.facilities.index') . '"', false)
            ->assertSee('data-url="' . route('user.facilities.details', 'rolle-hall') . '"', false)
            ->assertSee('action="' . route('shop.index') . '"', false);

        $this->get(route('user.facilities.index', ['search' => 'Rolle Hall', 'type' => '', 'guests' => '', 'date' => '']))
            ->assertOk()->assertSee('1 facility');
    }

    public function test_the_shop_finds_products_by_name_and_text(): void
    {
        $this->get('/shop?search=umbr')->assertOk()->assertSee('A nice Umbrella')->assertDontSee('A nice Keychain');
        $this->get('/shop?search=nice')->assertSee('A nice Umbrella')->assertSee('A nice Keychain');
        $this->get('/shop?search=nothing')->assertSee('No products found');
        $this->get('/shop')->assertSee('A nice Umbrella')->assertSee('A nice Keychain');
    }

    public function test_only_products_in_stock_can_be_added_from_the_list(): void
    {
        $card = fn (string $slug) => Blade::render('<x-product-card :product="$product" />', [
            'product' => Product::with('attributeValues', 'category')->firstWhere('slug', $slug),
        ]);

        $this->assertStringContainsString('data-add-to-cart', $card('umbrella'));
        $this->assertStringNotContainsString('data-add-to-cart', $card('keychain'));
        $this->assertStringContainsString('Unavailable', $card('keychain'));
    }

    public function test_the_navigation_fits_the_role(): void
    {
        $this->get('/')->assertSee('Create Account')->assertDontSee('Logout')->assertDontSee('Admin Panel');
        $this->actingAs($this->customer())->get('/')->assertSee('Order History')->assertDontSee('Admin Panel')->assertDontSee('Create Account');
        $this->actingAs($this->admin())->get('/')->assertSee('Admin Panel')->assertDontSee('Order History');
    }
}
