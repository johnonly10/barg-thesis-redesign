<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public static function publicPages(): array
    {
        return array_map(fn ($uri) => [$uri], ['/', '/shop', '/about-us', '/contact-us', '/login', '/register']);
    }

    public static function customerPages(): array
    {
        return array_map(fn ($uri) => [$uri], ['/account-dashboard', '/user/profile', '/account-order', '/order-history', '/user/reservations', '/user/reservation-history']);
    }

    public static function adminPages(): array
    {
        return array_map(fn ($uri) => [$uri], ['/admin/products', '/admin/categories', '/admin/orders', '/admin/facilities', '/admin/facilities/reservations', '/admin/users', '/admin/discounts', '/admin/addons', '/admin/contact', '/admin/profile']);
    }

    #[DataProvider('publicPages')]
    public function test_guests_see_public_pages(string $uri): void
    {
        $this->get($uri)->assertOk();
    }

    #[DataProvider('customerPages')]
    public function test_customer_pages_need_a_login(string $uri): void
    {
        $this->get($uri)->assertRedirect('/login');
        $this->actingAs($this->customer())->get($uri)->assertOk();
    }

    #[DataProvider('adminPages')]
    public function test_admin_pages_are_only_for_admins(string $uri): void
    {
        $this->get($uri)->assertRedirect('/login');
        $this->actingAs($this->customer())->get($uri)->assertForbidden();
        $this->actingAs($this->admin())->get($uri)->assertOk();
    }

    public function test_the_profile_update_only_changes_the_own_record(): void
    {
        $other = $this->customer(['phone_number' => '9000000000']);
        $user = $this->customer();

        $this->actingAs($user)->put('/user/profile/update', [
            'id' => $other->id,
            'phone_number' => '9111111111',
            'sex' => 'male',
            'year_level' => '2nd Year',
            'college_id' => $user->college_id,
            'course_id' => $user->course_id,
        ])->assertSessionHasNoErrors();

        $this->assertSame('9111111111', $user->fresh()->phone_number);
        $this->assertSame('9000000000', $other->fresh()->phone_number);
    }
}
