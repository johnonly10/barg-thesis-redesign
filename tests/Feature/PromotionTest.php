<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PromotionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Product $umbrella;
    private Product $mug;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();

        $this->user = $this->customer();
        $category = Category::create(['name' => 'Accessories', 'slug' => 'accessories']);
        [$this->umbrella, $this->mug] = array_map(fn ($name, $price) => Product::create([
            'name' => $name,
            'slug' => strtolower($name),
            'description' => 'Green',
            'price' => $price,
            'quantity' => 10,
            'category_id' => $category->id,
        ]), ['Umbrella', 'Mug'], [200, 100]);
    }

    private function promotion(array $data): Promotion
    {
        return Promotion::create($data + [
            'name' => 'Promo', 'kind' => 'sale', 'discount_type' => 'percent', 'value' => 10, 'is_active' => true, 'is_featured' => true,
        ]);
    }

    private function add(Product $product, int $quantity = 1)
    {
        return $this->actingAs($this->user)->post(route('cart.add'), ['id' => $product->id, 'quantity' => $quantity, 'price' => 1]);
    }

    private function order(array $data = [])
    {
        return $this->post(route('cart.place.an.order'), $data + [
            'reservation_date' => now()->addWeek()->next('Monday')->toDateString(),
            'time_slot' => '8:00 AM',
        ]);
    }

    private function pickedUpOrder(): void
    {
        $this->add($this->umbrella);
        $this->order();
        Order::latest('id')->first()->update(['status' => 'pickedup']);
    }

    public function test_a_sale_is_shown_and_charged_only_while_it_runs(): void
    {
        $this->get('/shop')->assertDontSee('₱180.00');
        $sale = $this->promotion([]);

        $this->get('/shop')->assertSee('₱180.00')->assertSee('₱200.00')->assertSee('10% off');
        $this->get(route('shop.product.details', 'umbrella'))->assertSee('₱180.00');

        $this->add($this->umbrella);
        $this->get(route('cart.index'))->assertSee('₱180.00')->assertSee('You save ₱20.00');

        $sale->update(['ends_at' => now()->subMinute()]);
        $this->get(route('cart.index'))->assertDontSee('₱180.00');
        $this->order();
        $this->assertEquals(200, Order::sole()->total);
    }

    public function test_a_total_that_changed_is_shown_again_before_ordering(): void
    {
        $sale = $this->promotion([]);
        $this->add($this->umbrella);
        $this->get(route('cart.checkout'))->assertOk()->assertSee('name="shown_total" value="180', false);
        $sale->update(['is_active' => false]);

        $this->order(['shown_total' => 180])->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_a_bundle_counts_for_complete_sets(): void
    {
        $this->promotion(['kind' => 'bundle', 'name' => 'Rain Set', 'discount_type' => 'fixed', 'value' => 50])
            ->products()->sync([$this->umbrella->id, $this->mug->id]);

        $this->add($this->umbrella, 2);
        $this->get(route('cart.index'))->assertDontSee('Rain Set');
        $this->add($this->mug);
        $this->get(route('cart.index'))->assertSee('Rain Set')->assertSee('₱450.00');
        $this->order();

        $order = Order::sole();
        $this->assertEquals(450, $order->total);
        $this->assertEquals(50, $order->discounts()->sum('amount'));
        $this->get(route('user.order.details', $order->id))->assertOk()->assertSee('Rain Set');
        $this->actingAs($this->admin())->get(route('admin.order.details', $order->id))->assertOk()->assertSee('Rain Set');

        $month = ['start_date' => now()->toDateString(), 'end_date' => now()->addMonth()->toDateString()];
        $this->get(route('admin.report-statements', $month))->assertOk()->assertSee('Bundles and coupons')->assertSee('₱450.00');
        $this->post(route('admin.report-statements.download'), $month)->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_a_coupon_follows_its_rules(): void
    {
        $this->promotion(['kind' => 'coupon', 'code' => 'WELCOME', 'min_spend' => 300, 'first_order_only' => true]);
        $apply = fn (string $code) => $this->post(route('cart.coupon.apply'), ['code' => $code]);

        $this->add($this->umbrella);
        $apply('NOTHING')->assertSessionHasErrors('code');
        $apply('welcome')->assertSessionHasErrors('code');
        $this->add($this->umbrella);
        $apply('welcome')->assertSessionHasNoErrors();
        $this->get(route('cart.index'))->assertSee('₱360.00');
        $this->order();
        $this->assertEquals(360, Order::sole()->total);

        $this->add($this->umbrella, 2);
        $apply('WELCOME')->assertSessionHasErrors('code');
    }

    public function test_a_coupon_cannot_be_used_more_often_than_allowed(): void
    {
        $this->promotion(['kind' => 'coupon', 'code' => 'ONCE', 'usage_limit' => 1]);
        $this->add($this->umbrella);
        $this->post(route('cart.coupon.apply'), ['code' => 'ONCE'])->assertSessionHasNoErrors();
        $this->order();

        $this->user = $this->customer();
        $this->add($this->umbrella);
        $this->post(route('cart.coupon.apply'), ['code' => 'ONCE'])->assertSessionHasErrors('code');
    }

    public function test_only_customers_who_received_a_product_can_review_it(): void
    {
        $review = fn (Product $product) => $this->actingAs($this->user)->post(route('reviews.product', $product), ['rating' => 4, 'comment' => 'Strong']);

        $review($this->umbrella)->assertForbidden();
        $this->pickedUpOrder();
        $review($this->mug)->assertForbidden();
        $review($this->umbrella)->assertSessionHasNoErrors();
        $review($this->umbrella);

        $this->assertDatabaseCount('reviews', 1);
        $this->get(route('shop.product.details', 'umbrella'))->assertSee('Strong')->assertSee('Verified buyer');

        $this->actingAs($this->admin())->put(route('admin.reviews.toggle', Review::sole()));
        $this->get(route('shop.product.details', 'umbrella'))->assertDontSee('Strong');
    }

    public function test_the_wishlist_belongs_to_a_customer(): void
    {
        $toggle = fn () => $this->postJson(route('user.wishlist.toggle', $this->umbrella));

        $toggle()->assertUnauthorized();
        $this->actingAs($this->user);
        $toggle()->assertOk()->assertJson(['saved' => true]);
        $this->get(route('user.wishlist'))->assertOk()->assertSee('Umbrella');
        $toggle()->assertJson(['saved' => false]);
        $this->get(route('user.wishlist'))->assertSee('Your wishlist is empty');
    }

    public function test_the_cart_panel_and_quick_view_load(): void
    {
        $this->getJson(route('cart.drawer'))->assertOk()->assertJson(['count' => 0]);
        $this->add($this->umbrella, 2);
        $this->assertStringContainsString('Umbrella', $this->getJson(route('cart.drawer'))->assertJson(['count' => 2])->json('html'));
        $this->get(route('shop.product.quick-view', 'umbrella'))->assertOk()->assertSee('data-product-form', false);
    }

    public function test_an_admin_manages_promotions(): void
    {
        $data = ['name' => 'Payday', 'kind' => 'sale', 'discount_type' => 'percent', 'value' => 20, 'is_active' => 1,
            'starts_at' => '2030-01-01T08:00', 'products' => [$this->umbrella->id]];

        $this->actingAs($this->user)->post(route('admin.promotions.store'), $data);
        $this->assertDatabaseCount('promotions', 0);

        $this->actingAs($this->admin())->post(route('admin.promotions.store'), $data)->assertRedirect(route('admin.promotions.index'));
        $promotion = Promotion::sole();
        // 8:00 in the Philippines.
        $this->assertSame('2030-01-01 00:00:00', $promotion->starts_at->utc()->toDateTimeString());
        $this->get(route('admin.promotions.index'))->assertOk()->assertSee('Payday')->assertSee('Scheduled');
        $this->get(route('admin.promotions.create'))->assertOk();
        $this->get(route('admin.promotions.edit', $promotion))->assertOk()->assertSee('2030-01-01T08:00');

        $this->post(route('admin.promotions.store'), ['value' => 120] + $data)->assertSessionHasErrors('value');
        $this->post(route('admin.promotions.store'), ['kind' => 'coupon'] + $data)->assertSessionHasErrors('code');
        $this->put(route('admin.promotions.toggle', $promotion));
        $this->assertFalse($promotion->fresh()->is_active);
    }

    public function test_the_conversion_report_counts_the_steps(): void
    {
        $this->pickedUpOrder();
        $this->actingAs($this->user)->get(route('shop.product.details', 'mug'))->assertOk();

        $this->assertDatabaseHas('site_events', ['name' => 'purchase']);
        $this->actingAs($this->admin())->get(route('admin.reports.conversions'))->assertOk()->assertSee('Mug');
        $this->get(route('admin.reviews'))->assertOk();
    }
}
