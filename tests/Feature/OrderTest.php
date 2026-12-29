<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();

        $this->user = $this->customer();
        $this->product = Product::create([
            'name' => 'Umbrella',
            'slug' => 'umbrella',
            'description' => 'Green',
            'price' => 220,
            'quantity' => 5,
            'category_id' => Category::create(['name' => 'Accessories', 'slug' => 'accessories'])->id,
        ]);
    }

    private function addToCart(int $quantity)
    {
        return $this->actingAs($this->user)->post('/cart/add', [
            'id' => $this->product->id,
            'name' => $this->product->name,
            'price' => $this->product->price,
            'quantity' => $quantity,
        ]);
    }

    private function placeOrder(string $slot = '8:00 AM')
    {
        return $this->post(route('cart.place.an.order'), ['reservation_date' => now()->addWeek()->next('Monday')->toDateString(), 'time_slot' => $slot]);
    }

    public function test_an_order_is_placed_and_takes_the_stock(): void
    {
        $this->addToCart(2)->assertOk();
        $this->placeOrder()->assertRedirect(route('cart.order.confirmation'));

        $order = Order::with('orderItems', 'transaction')->sole();

        $this->assertSame('reserved', $order->status);
        $this->assertEquals(440, $order->total);
        $this->assertEquals(2, $order->orderItems->sole()->quantity);
        $this->assertSame('unpaid', $order->transaction->status);
        $this->assertEquals(3, $this->product->fresh()->quantity);
    }

    public function test_more_than_the_stock_cannot_be_added(): void
    {
        $this->addToCart(6)->assertRedirect()->assertSessionHas('error');
    }

    public function test_an_unknown_time_slot_is_refused(): void
    {
        $this->addToCart(1);
        $this->placeOrder('3:33 AM');

        $this->assertDatabaseCount('orders', 0);
        $this->assertEquals(5, $this->product->fresh()->quantity);
    }

    public function test_the_admin_completes_or_cancels_an_order(): void
    {
        $this->addToCart(1);
        $this->placeOrder();
        $order = Order::sole();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.order.complete-payment', $order->id), ['amount_paid' => 100])
            ->assertSessionHasErrors('amount_paid');
        $this->post(route('admin.order.complete-payment', $order->id), ['amount_paid' => 500])->assertSessionHasNoErrors();

        $this->assertSame('pickedup', $order->fresh()->status);
        $this->assertEquals(280, $order->transaction()->first()->change);
    }

    public function test_a_canceled_order_returns_the_stock(): void
    {
        $this->addToCart(2);
        $this->placeOrder();
        $order = Order::sole();

        $this->actingAs($this->admin())->put(route('admin.order.status.update'), [
            'order_id' => $order->id,
            'order_status' => 'canceled',
            'canceled_reason' => 'Not available',
        ])->assertSessionHasNoErrors();

        $this->assertSame('canceled', $order->fresh()->status);
        $this->assertEquals(5, $this->product->fresh()->quantity);
    }
}
