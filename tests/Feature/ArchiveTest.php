<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Discount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArchiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->admin());
    }

    public function test_a_discount_is_created_validated_archived_and_restored(): void
    {
        $this->post(route('discounts.store'), ['name' => '', 'percent' => 120])->assertSessionHasErrors(['name', 'percent']);
        $this->post(route('discounts.store'), ['name' => 'Alumni', 'percent' => 10, 'active' => 1])->assertSessionHasNoErrors();

        $discount = Discount::sole();

        $this->put(route('discounts.archive', $discount));
        $this->assertFalse((bool) $discount->fresh()->active);
        $this->get(route('discounts.archived'))->assertSee('Alumni');

        $this->post(route('discounts.restore.bulk'), ['ids' => [$discount->id]]);
        $this->assertTrue((bool) $discount->fresh()->active);
        $this->get(route('discounts.archived'))->assertDontSee('Alumni');
    }

    public function test_a_category_is_archived_with_its_children(): void
    {
        $parent = Category::create(['name' => 'Apparel', 'slug' => 'apparel']);
        $child = Category::create(['name' => 'Caps', 'slug' => 'caps', 'parent_id' => $parent->id]);

        $this->delete(route('admin.category.archive', $parent->id));
        $this->assertSoftDeleted($parent);
        $this->assertSoftDeleted($child);

        $this->put(route('admin.category.restore', $parent->id));
        $this->assertNotSoftDeleted($parent);
        $this->assertNotSoftDeleted($child);
    }
}
