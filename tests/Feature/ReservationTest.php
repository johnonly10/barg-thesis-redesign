<?php

namespace Tests\Feature;

use App\Models\AddonPayment;
use App\Models\AddonReservation;
use App\Models\AddonTransaction;
use App\Models\Facility;
use App\Models\Payment;
use App\Models\QualificationApproval;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use RefreshDatabase;

    private Facility $hall;
    private User $user;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('public');

        $this->user = $this->customer();
        $this->admin = $this->admin();
        $this->hall = Facility::create([
            'created_by' => $this->admin->id,
            'name' => 'Rolle Hall',
            'slug' => 'rolle-hall',
            'facility_type' => 'whole_place',
            'description' => 'Hall',
            'rules_and_regulations' => '1. Be on time',
            'requirements' => 'facilities/requirements.pdf',
            'image' => 'facilities/hall.jpg',
        ]);
        $this->hall->facilityAttributes()->create(['whole_capacity' => 300]);
        $this->hall->prices()->create(['name' => 'Regular', 'value' => 30000, 'price_type' => 'whole']);
    }

    private function book(): Payment
    {
        $day = now()->addMonth()->toDateString();
        $dates = ['date_from' => $day, 'date_to' => $day, 'time_start' => '08:00', 'time_end' => '17:00'];

        $this->actingAs($this->user)->get('/user/facilities/rolle-hall')->assertOk();
        $this->post(route('facility.reserve'), $dates + [
            'facility_id' => $this->hall->id,
            'facility_type' => 'whole_place',
            'facility_attribute_id' => $this->hall->facilityAttributes()->value('id'),
            'client_type' => 30000,
            'total_price' => 30000,
        ])->assertRedirect(route('facility.checkout'));
        $this->get(route('facility.checkout'))->assertOk()->assertSee('30,000.00');
        $this->post(route('user.facilities.placeReservation'), $dates + [
            'qualification' => UploadedFile::fake()->create('id.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors()->assertSessionMissing('error');

        return Payment::sole();
    }

    private function setStatus(Payment $payment, array $data)
    {
        return $this->actingAs($this->admin)->patchJson(route('admin.facilities.reservations.update', $payment), $data);
    }

    public function test_a_reservation_is_placed_with_its_document(): void
    {
        $payment = $this->book();

        $this->assertSame('pending', $payment->status);
        $this->assertEquals(30000, $payment->total_price);
        $this->assertSame('pending', QualificationApproval::sole()->status);
        $this->assertDatabaseCount('transaction_reservations', 1);
    }

    public function test_forfeiting_an_add_on_cancels_every_day_of_the_reservation(): void
    {
        $addon = $this->hall->addons()->create(['user_id' => $this->admin->id, 'name' => 'Cleaning', 'price_type' => 'flat_rate', 'base_price' => 1000, 'is_refundable' => true]);
        $held = AddonReservation::create(['addon_id' => $addon->id]);
        $addonPayment = AddonPayment::create(['addon_id' => $addon->id, 'addon_reservation_id' => $held->id, 'total' => 1000, 'status' => 'downpayment', 'downpayment_amount' => 400]);
        $reservation = null;

        foreach ([10, 11, 12] as $days) {
            $day = $this->hall->availabilities()->create([
                'facility_attribute_id' => $this->hall->facilityAttributes()->value('id'), 'date_from' => now()->addDays($days), 'date_to' => now()->addDays($days), 'remaining_capacity' => 0,
            ]);
            $reservation ??= Payment::create(['availability_id' => $day->id, 'user_id' => $this->user->id, 'status' => 'pending', 'total_price' => 90000]);
            $line = $reservation->transactionReservations()->create([
                'availability_id' => $day->id, 'user_id' => $this->user->id, 'price_id' => $this->hall->prices()->value('id'), 'quantity' => 1, 'status' => 'pending',
            ]);
        }

        AddonTransaction::create(['transaction_reservation_id' => $line->id, 'addon_id' => $addon->id, 'addon_reservation_id' => $held->id, 'addon_payment_id' => $addonPayment->id, 'status' => 'unpaid']);

        $this->actingAs($this->admin)->putJson(route('admin.addon-payments.update', $addonPayment->id), ['status' => 'forfeit'])
            ->assertOk()->assertJsonPath('data.new_reservation_status', 'canceled');

        $this->assertSame('canceled', $reservation->fresh()->status);
        $this->assertSame(['canceled', 'canceled', 'canceled'], $reservation->transactionReservations()->pluck('status')->all());
        $this->assertSame([300, 300, 300], $this->hall->availabilities()->pluck('remaining_capacity')->map(fn ($left) => (int) $left)->all());
    }

    /**
     * Two people booked 2 + 3 places of a pool with 50 places, somebody else 10. Speakers and a refundable cleaning fee belong to it.
     *
     * @return array{Payment, AddonPayment, AddonReservation}
     */
    private function sharedBookingWithAddons(): array
    {
        $pool = Facility::create([
            'created_by' => $this->admin->id, 'name' => 'Pool', 'slug' => 'pool', 'facility_type' => 'both', 'description' => 'Pool',
            'rules_and_regulations' => '1. No running', 'requirements' => 'facilities/requirements.pdf', 'image' => 'facilities/pool.jpg',
        ]);
        $attribute = $pool->facilityAttributes()->create(['whole_capacity' => 50]);
        $price = $pool->prices()->create(['name' => 'Adult', 'value' => 100, 'price_type' => 'individual', 'is_there_a_quantity' => true]);
        $day = $pool->availabilities()->create(['facility_attribute_id' => $attribute->id, 'date_from' => '2030-05-01', 'date_to' => '2030-05-01', 'remaining_capacity' => 35]);
        $reservation = Payment::create(['availability_id' => $day->id, 'user_id' => $this->user->id, 'status' => 'pending', 'total_price' => 500]);

        foreach ([2, 3] as $quantity) {
            $line = $reservation->transactionReservations()->create(['availability_id' => $day->id, 'user_id' => $this->user->id, 'price_id' => $price->id, 'quantity' => $quantity, 'status' => 'pending']);
        }

        $addon = fn (string $name, bool $refundable) => $pool->addons()->create(['user_id' => $this->admin->id, 'name' => $name, 'price_type' => 'per_item', 'base_price' => 400, 'quantity' => 5, 'is_refundable' => $refundable])->id;
        $speakers = AddonReservation::create(['addon_id' => $speakerId = $addon('Speakers', false), 'quantity' => 2, 'remaining_quantity' => 3, 'date_from' => '2030-05-01', 'date_to' => '2030-05-01']);
        $cleaning = AddonReservation::create(['addon_id' => $cleaningId = $addon('Cleaning', true)]);
        $fee = AddonPayment::create(['addon_id' => $cleaningId, 'addon_reservation_id' => $cleaning->id, 'total' => 400, 'status' => 'paid', 'downpayment_amount' => 400]);
        AddonTransaction::create(['transaction_reservation_id' => $line->id, 'addon_id' => $speakerId, 'addon_reservation_id' => $speakers->id, 'status' => 'unpaid']);
        AddonTransaction::create(['transaction_reservation_id' => $line->id, 'addon_id' => $cleaningId, 'addon_reservation_id' => $cleaning->id, 'addon_payment_id' => $fee->id, 'status' => 'unpaid']);

        return [$reservation, $fee, $speakers];
    }

    private function assertReleasedOnce(Payment $reservation, AddonPayment $fee, AddonReservation $speakers): void
    {
        $this->assertSame('canceled', $reservation->fresh()->status);
        $this->assertEquals(40, $reservation->availability()->first()->remaining_capacity, 'Exactly the five booked places come back.');
        $this->assertSame(['forfeit', 'forfeit'], AddonTransaction::pluck('status')->all());
        $this->assertNull($speakers->fresh()->date_from, 'The speakers can be booked again on that day.');
        $this->assertSame('forfeit', $fee->fresh()->status);
    }

    public function test_forfeiting_releases_the_other_add_ons_and_all_places(): void
    {
        [$reservation, $fee, $speakers] = $this->sharedBookingWithAddons();

        $this->actingAs($this->admin)->putJson(route('admin.addon-payments.update', $fee->id), ['status' => 'forfeit'])->assertOk();

        $this->assertReleasedOnce($reservation, $fee, $speakers);
    }

    public function test_canceling_gives_the_places_back_only_once(): void
    {
        [$reservation, $fee, $speakers] = $this->sharedBookingWithAddons();

        $this->setStatus($reservation, ['status' => 'canceled', 'cancellation_reason' => 'Typhoon'])->assertOk();

        $this->assertReleasedOnce($reservation, $fee, $speakers);
    }

    public function test_only_a_running_rental_period_can_start_in_the_past(): void
    {
        $start = now()->subDays(3)->toDateString();
        $dorm = Facility::create([
            'created_by' => $this->admin->id, 'name' => 'Dormitory', 'slug' => 'dormitory', 'facility_type' => 'individual', 'description' => 'Dorm',
            'rules_and_regulations' => '1. Quiet', 'requirements' => 'facilities/requirements.pdf', 'image' => 'facilities/dorm.jpg',
        ]);
        $room = $dorm->facilityAttributes()->create(['room_name' => 'Room 1', 'capacity' => 4]);
        $price = $dorm->prices()->create([
            'name' => 'Semester', 'value' => 1500, 'price_type' => 'individual', 'is_based_on_days' => true,
            'date_from' => $start, 'date_to' => now()->addMonths(5)->toDateString(),
        ]);
        $data = [
            'facility_id' => $dorm->id, 'facility_type' => 'individual', 'facility_attribute_id' => $room->id, 'price_id' => $price->id, 'total_price' => 1500,
            'date_from' => $start, 'date_to' => $price->date_to->toDateString(),
        ];

        $this->actingAs($this->user)->post(route('facility.reserve'), $data)->assertSessionDoesntHaveErrors('date_from');
        $this->post(route('facility.reserve'), ['date_from' => now()->subDay()->toDateString()] + $data)->assertSessionHasErrors('date_from');

        $price->update(['date_to' => now()->subDay()]);
        $this->post(route('facility.reserve'), $data)->assertSessionHasErrors('date_from');
    }

    public function test_a_facility_under_maintenance_cannot_be_reserved(): void
    {
        $day = now()->addMonth()->toDateString();
        $dates = ['date_from' => $day, 'date_to' => $day, 'time_start' => '08:00', 'time_end' => '17:00'];
        $this->actingAs($this->user)->post(route('facility.reserve'), $dates + [
            'facility_id' => $this->hall->id,
            'facility_type' => 'whole_place',
            'facility_attribute_id' => $this->hall->facilityAttributes()->value('id'),
            'client_type' => 30000,
            'total_price' => 30000,
        ]);

        // Closed after the customer has reached the checkout
        $this->hall->update(['status' => 'maintenance']);
        $this->post(route('user.facilities.placeReservation'), $dates + ['qualification' => UploadedFile::fake()->create('id.pdf', 100, 'application/pdf')]);

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_the_admin_approves_reserves_and_completes(): void
    {
        $payment = $this->book();

        $this->actingAs($this->admin)
            ->patchJson(route('admin.facilities.reservations.qualification.update', QualificationApproval::sole()->id), ['status' => 'approved'])
            ->assertOk();

        foreach (['reserved', 'completed'] as $status) {
            $this->setStatus($payment, ['status' => $status])->assertOk();
            $this->assertSame($status, $payment->fresh()->status);
        }
    }

    public function test_a_cancellation_needs_a_reason_and_is_final(): void
    {
        $payment = $this->book();
        $this->actingAs($this->admin)
            ->patchJson(route('admin.facilities.reservations.qualification.update', QualificationApproval::sole()->id), ['status' => 'approved']);

        $this->setStatus($payment, ['status' => 'canceled'])->assertUnprocessable();
        $this->setStatus($payment, ['status' => 'canceled', 'cancellation_reason' => 'Typhoon'])->assertOk();
        $this->assertSame('canceled', $payment->fresh()->status);
        $this->setStatus($payment, ['status' => 'reserved'])->assertForbidden();
    }

    public function test_a_customer_cannot_change_a_reservation_status(): void
    {
        $payment = $this->book();

        $this->patchJson(route('admin.facilities.reservations.update', $payment), ['status' => 'reserved'])->assertForbidden();
        $this->assertSame('pending', $payment->fresh()->status);
    }

    private function request(array $data = []): array
    {
        $day = now()->addMonth()->toDateString();

        return $data + [
            'facility_id' => $this->hall->id,
            'facility_type' => 'whole_place',
            'facility_attribute_id' => $this->hall->facilityAttributes()->value('id'),
            'date_from' => $day, 'date_to' => $day, 'time_start' => '08:00', 'time_end' => '17:00',
            'client_type' => 30000,
            'total_price' => 30000,
        ];
    }

    private function document(): array
    {
        return ['qualification' => UploadedFile::fake()->create('id.pdf', 100, 'application/pdf')];
    }

    public function test_the_price_of_the_browser_is_not_used(): void
    {
        $this->actingAs($this->user)->post(route('facility.reserve'), $this->request(['client_type' => 1, 'total_price' => 1]));
        $this->post(route('user.facilities.placeReservation'), $this->document());

        $this->assertDatabaseMissing('payments', ['total_price' => 1]);
    }

    public function test_add_ons_are_charged_with_their_own_price(): void
    {
        $addon = fn (string $name, int $price, bool $refundable = false) => $this->hall->addons()->create([
            'user_id' => $this->admin->id, 'name' => $name, 'price_type' => 'flat_rate', 'base_price' => $price,
            'billing_cycle' => 'per_contract', 'is_based_on_quantity' => false, 'is_available' => true,
            'is_refundable' => $refundable, 'show' => 'both',
        ]);
        $addon('Catering', 900);
        $wall = $addon('LED Wall', 15000);
        $fee = $addon('Cleaning', 1000, true);

        $this->actingAs($this->user)->post(route('facility.reserve'), $this->request([
            'selected_price' => 30000,
            'addon_values' => [$wall->id => 1],
            'addon_names' => [$wall->id => 'LED Wall'],
            'addon_types' => [$wall->id => 'flat_rate'],
            'addon_billing_cycle' => [$wall->id => 'per_contract'],
            'addon_is_quantity_based' => [$wall->id => 0],
            'addon_checkbox' => [$wall->id => 1],
            'refundable_addon_ids' => [$fee->id],
            'refundable_addon_prices' => [$fee->id => 1],
        ]))->assertRedirect(route('facility.checkout'));

        $quote = session('reservation_data');
        $this->assertEquals([15000, 1000, 46000], [$quote['addons_total'], $quote['refundable_total'], $quote['total_price']]);
        $this->assertSame('LED Wall', $quote['addons'][0]['addon_name']);
    }

    public function test_a_taken_day_cannot_be_booked_again(): void
    {
        $this->book();
        $this->actingAs($this->customer())->post(route('facility.reserve'), $this->request());
        $this->post(route('user.facilities.placeReservation'), $this->request() + $this->document());

        $this->assertDatabaseCount('payments', 1);
    }

    public function test_a_reservation_that_was_sent_is_not_sent_twice(): void
    {
        $this->book();
        $this->post(route('user.facilities.placeReservation'), $this->document());

        $this->assertDatabaseCount('payments', 1);
    }

    public function test_facilities_are_found_by_size_and_date_and_compared(): void
    {
        $this->book();
        $url = fn (array $filters) => route('user.facilities.index', $filters);

        $this->get($url(['guests' => 300]))->assertOk()->assertSee('Check Dates and Reserve');
        $this->get($url(['guests' => 301]))->assertSee('No facility matches');
        $this->get($url(['date' => now()->addMonth()->toDateString()]))->assertSee('No facility matches');
        $this->get($url(['date' => now()->addMonths(2)->toDateString()]))->assertSee('Check Dates and Reserve');

        $other = $this->hall->replicate()->fill(['name' => 'Small Hall', 'slug' => 'small-hall']);
        $other->save();
        $this->get(route('facilities.compare', ['ids' => "{$this->hall->id},{$other->id}"]))->assertOk()
            ->assertSee('Small Hall')->assertSee('Regular: ₱30,000.00');
    }

    public function test_only_guests_who_stayed_can_review_a_facility(): void
    {
        $payment = $this->book();
        $review = fn () => $this->actingAs($this->user)
            ->post(route('reviews.facility', $this->hall), ['rating' => 5, 'comment' => 'Clean hall']);

        $review()->assertForbidden();
        $payment->update(['status' => 'completed']);
        $review()->assertSessionHasNoErrors();
        $this->get('/user/facilities/rolle-hall')->assertSee('Clean hall')->assertSee('Verified guest');
        $this->get('/')->assertSee('Clean hall');
    }
}
