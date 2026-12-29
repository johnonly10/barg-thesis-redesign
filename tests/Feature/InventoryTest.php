<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();

        $this->admin = $this->admin();
        $this->product = Product::create([
            'name' => 'Umbrella',
            'slug' => 'umbrella',
            'sku' => 'UMB-01',
            'description' => 'Green',
            'price' => 220,
            'quantity' => 5,
            'category_id' => Category::create(['name' => 'Accessories', 'slug' => 'accessories'])->id,
        ]);
    }

    private function change(array $data)
    {
        return $this->actingAs($this->admin)->post(route('admin.stock.store', $this->product), $data + ['reason' => 'New delivery']);
    }

    private function lastMovement(): StockMovement
    {
        return StockMovement::latest('id')->first();
    }

    public function test_every_kind_of_change_is_recorded(): void
    {
        foreach ([['stock_in', 10, 15, 10], ['stock_out', 3, 12, -3], ['adjustment', 0, 0, -12]] as [$type, $quantity, $after, $change]) {
            $this->change(['type' => $type, 'quantity' => $quantity, 'reference' => 'DR-7'])->assertSessionHasNoErrors();

            $movement = $this->lastMovement();
            $this->assertSame([$type, $change, $after], [$movement->type, (int) $movement->change, (int) $movement->quantity_after]);
            $this->assertSame([$this->admin->id, 'New delivery', 'DR-7'], [$movement->user_id, $movement->reason, $movement->reference]);
            $this->assertEquals($after, $this->product->fresh()->quantity);
        }

        $this->assertSame('outofstock', $this->product->fresh()->stock_status);
    }

    public function test_stock_cannot_become_negative_and_needs_a_reason(): void
    {
        $count = StockMovement::count();

        $this->change(['type' => 'stock_out', 'quantity' => 6]);
        $this->change(['type' => 'stock_in', 'quantity' => 6, 'reason' => ''])->assertSessionHasErrors('reason', null, 'stock');

        $this->assertEquals(5, $this->product->fresh()->quantity);
        $this->assertSame($count, StockMovement::count());
    }

    public function test_the_stock_of_a_variant_is_changed(): void
    {
        $variant = $this->product->attributeValues()->create([
            'product_attribute_id' => ProductAttribute::create(['name' => 'Size'])->id, 'value' => 'M', 'price' => 200, 'quantity' => 2, 'stock_status' => 'instock',
        ]);

        $this->change(['type' => 'stock_in', 'quantity' => 4])->assertSessionHasErrors('variant_id', null, 'stock');
        $this->change(['type' => 'stock_in', 'quantity' => 4, 'variant_id' => $variant->id])->assertSessionHasNoErrors();

        $this->assertEquals(6, $variant->fresh()->quantity);
        $this->assertSame($variant->id, $this->lastMovement()->variant_id);
    }

    public function test_an_order_and_its_cancellation_are_recorded(): void
    {
        $this->actingAs($this->customer())->post('/cart/add', ['id' => $this->product->id, 'name' => 'Umbrella', 'price' => 220, 'quantity' => 2]);
        $this->post(route('cart.place.an.order'), ['reservation_date' => now()->addWeek()->next('Monday')->toDateString(), 'time_slot' => '8:00 AM']);
        $order = Order::sole();

        $this->assertSame(['sale', -2, $order->id], [$this->lastMovement()->type, (int) $this->lastMovement()->change, $this->lastMovement()->order_id]);

        $this->actingAs($this->admin)->put(route('admin.order.status.update'), ['order_id' => $order->id, 'order_status' => 'canceled', 'canceled_reason' => 'Not available']);

        $this->assertSame(['return', 2, $order->id], [$this->lastMovement()->type, (int) $this->lastMovement()->change, $this->lastMovement()->order_id]);
        $this->assertEquals(5, $this->product->fresh()->quantity);
    }

    public function test_directors_and_customers_cannot_change_products(): void
    {
        foreach ([$this->admin('DIR'), $this->customer()] as $user) {
            $this->actingAs($user)->post(route('admin.stock.store', $this->product), ['type' => 'stock_in', 'quantity' => 1, 'reason' => 'x']);
            $this->actingAs($user)->post(route('admin.products.bulk'), ['action' => 'archive', 'ids' => [$this->product->id]]);
        }

        $this->assertEquals(5, $this->product->fresh()->quantity);
        $this->assertFalse((bool) $this->product->fresh()->archived);
    }

    public function test_products_are_filtered_exported_and_archived_together(): void
    {
        $other = Product::create(['name' => 'Mug', 'slug' => 'mug', 'description' => 'Mug', 'price' => 90, 'quantity' => 0, 'category_id' => $this->product->category_id]);
        $this->actingAs($this->admin);

        $this->get(route('admin.products', ['search' => 'UMB-01']))->assertOk()->assertSee('Umbrella')->assertDontSee(route('admin.products.show', $other->id));

        $csv = $this->get(route('admin.products.export', ['ids' => [$other->id]]))->assertOk()->streamedContent();
        $this->assertStringContainsString('Mug', $csv);
        $this->assertStringNotContainsString('Umbrella', $csv);

        $this->post(route('admin.products.bulk'), ['action' => 'archive', 'ids' => [$this->product->id, $other->id]])->assertSessionHasNoErrors();
        $this->assertSame(2, Product::where('archived', true)->count());
    }

    public function test_the_search_finds_products_by_sku(): void
    {
        $this->actingAs($this->admin)->getJson(route('admin.search', ['q' => 'UMB-01']))->assertOk()->assertSee('Umbrella');
        $this->getJson(route('admin.search', ['q' => 'u']))->assertExactJson(['groups' => []]);
    }
}
