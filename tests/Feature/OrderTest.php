<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\OrderCanceledNotification;
use App\Services\Shared\OrderCancellationService;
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

    private function cancelAsAdmin(Order $order, string $status = 'canceled')
    {
        return $this->actingAs($this->admin())->put(route('admin.order.status.update'), ['order_id' => $order->id, 'order_status' => $status, 'canceled_reason' => 'Not available']);
    }

    public function test_a_canceled_order_is_final(): void
    {
        $this->addToCart(2);
        $this->placeOrder();
        $order = Order::sole();
        $this->cancelAsAdmin($order)->assertSessionHasNoErrors();

        $this->cancelAsAdmin($order)->assertSessionHasErrors('canceled_reason');
        $this->cancelAsAdmin($order, 'reserved')->assertSessionHasErrors('order_status');
        $this->post(route('admin.order.complete-payment', $order->id), ['amount_paid' => 500])->assertSessionHasErrors('amount_paid');

        $this->assertSame(['canceled', 'unpaid'], [$order->fresh()->status, $order->transaction()->first()->status]);
        $this->assertEquals(5, $this->product->fresh()->quantity, 'The stock comes back once.');
        Notification::assertSentToTimes($this->user, OrderCanceledNotification::class, 1);
    }

    public function test_a_paid_order_is_final(): void
    {
        $this->addToCart(2);
        $this->placeOrder();
        $order = Order::sole();
        $pay = fn (int $amount) => $this->actingAs($this->admin())->post(route('admin.order.complete-payment', $order->id), ['amount_paid' => $amount]);
        $pay(500)->assertSessionHasNoErrors();

        $this->cancelAsAdmin($order)->assertSessionHasErrors('canceled_reason');
        $pay(1000)->assertSessionHasErrors('amount_paid');

        $this->assertSame('pickedup', $order->fresh()->status);
        $this->assertEquals([500, 60], [$order->transaction()->first()->amount_paid, $order->transaction()->first()->change]);
        $this->assertEquals(3, $this->product->fresh()->quantity);
    }

    public function test_a_full_time_slot_takes_no_more_orders(): void
    {
        $day = now()->addWeek()->next('Monday')->toDateString();
        foreach (range(1, 49) as $i) {
            Order::create(['user_id' => $this->user->id, 'total' => 1, 'reservation_date' => $day, 'time_slot' => '8:00 AM', 'status' => 'reserved']);
        }

        foreach ([50, 50] as $expected) {
            $this->addToCart(1);
            $this->placeOrder();
            $this->assertDatabaseCount('orders', $expected);
        }

        $this->placeOrder('9:00 AM');
        $this->assertDatabaseCount('orders', 51);
    }

    private function orderFor(int $daysAgo): Order
    {
        $this->addToCart(2);
        $this->placeOrder();
        $order = Order::latest('id')->first();
        $order->update(['reservation_date' => today()->subDays($daysAgo)]);

        return $order;
    }

    public function test_unclaimed_orders_are_canceled_and_can_be_booked_again(): void
    {
        $order = $this->orderFor(2);

        $this->artisan('orders:cancel-unpaid-orders --dry-run')->expectsOutputToContain('1 orders would be canceled')->assertSuccessful();
        $this->assertSame('reserved', $order->fresh()->status);

        $this->artisan('orders:cancel-unpaid-orders')->expectsOutputToContain('1 orders canceled')->assertSuccessful();

        $this->assertSame(['canceled', null], [$order->fresh()->status, $order->fresh()->updated_by]);
        $this->assertSame('unpaid', $order->transaction()->first()->status);
        $this->assertEquals(5, $this->product->fresh()->quantity);
        Notification::assertSentToTimes($this->user, OrderCanceledNotification::class, 1);

        // Running again changes nothing
        $this->artisan('orders:cancel-unpaid-orders')->expectsOutputToContain('0 orders canceled');
        $this->assertEquals(5, $this->product->fresh()->quantity);

        $this->actingAs($this->user)->get(route('user.order.details', $order->id))->assertOk()->assertSee(route('user.order.rebook', $order->id));
        $this->post(route('user.order.rebook', $order->id))->assertRedirect()->assertSessionMissing('error');
    }

    public function test_orders_that_are_paid_or_not_yet_due_are_kept(): void
    {
        $order = $this->orderFor(1);
        $this->artisan('orders:cancel-unpaid-orders')->expectsOutputToContain('0 orders canceled');

        $order->update(['reservation_date' => today()->subDays(5)]);
        $due = app(OrderCancellationService::class)->unclaimedOrders()->sole();
        $order->transaction()->update(['status' => 'paid']);

        // Paid between the search and the cancellation
        $this->assertFalse(app(OrderCancellationService::class)->cancelUnclaimed($due));
        $this->assertSame('reserved', $order->fresh()->status);
        Notification::assertNotSentTo($this->user, OrderCanceledNotification::class);
    }
}
