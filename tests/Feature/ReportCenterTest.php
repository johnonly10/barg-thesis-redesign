<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Facility;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Services\Admin\Reports\RevenueService;
use App\Support\Reports\DateRange;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ReportCenterTest extends TestCase
{
    use RefreshDatabase;

    private Facility $hall;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();

        $customer = $this->customer();
        $product = Product::create([
            'name' => 'Umbrella', 'slug' => 'umbrella', 'description' => 'Green', 'price' => 100, 'quantity' => 5,
            'category_id' => Category::create(['name' => 'Accessories', 'slug' => 'accessories'])->id,
        ]);

        // Only the first order is claimed and paid.
        foreach ([['pickedup', 'paid', 100], ['pickedup', 'unpaid', 200], ['reserved', 'unpaid', 400], ['canceled', 'unpaid', 800]] as [$status, $paid, $total]) {
            $order = Order::forceCreate([
                'user_id' => $customer->id,
                'reservation_date' => today(), 'time_slot' => '8:00 AM', 'status' => $status, 'total' => $total,
                'picked_up_date' => $status === 'pickedup' ? today() : null,
            ]);
            $order->orderItems()->create(['product_id' => $product->id, 'price' => 100, 'quantity' => $total / 100]);
            $order->transaction()->create(['user_id' => $customer->id, 'status' => $paid, 'amount_paid' => $paid === 'paid' ? $total : 0, 'change' => 0]);
        }

        $this->hall = Facility::create([
            'created_by' => $this->admin()->id, 'name' => 'Rolle Hall', 'slug' => 'rolle-hall', 'facility_type' => 'whole_place', 'description' => 'Hall',
            'rules_and_regulations' => '1. Be on time', 'requirements' => 'facilities/requirements.pdf', 'image' => 'facilities/hall.jpg',
        ]);
        $this->hall->facilityAttributes()->create(['whole_capacity' => 300]);
        $price = $this->hall->prices()->create(['name' => 'Regular', 'value' => 1000, 'price_type' => 'whole']);

        foreach (['completed' => 1000, 'reserved' => 2000, 'pending' => 4000, 'canceled' => 8000] as $status => $total) {
            $availability = $this->hall->availabilities()->create(['date_from' => today(), 'date_to' => today(), 'remaining_capacity' => 0]);
            $payment = Payment::create(['availability_id' => $availability->id, 'user_id' => $customer->id, 'status' => $status, 'total_price' => $total]);
            $payment->transactionReservations()->create(['availability_id' => $availability->id, 'user_id' => $customer->id, 'price_id' => $price->id, 'quantity' => 1, 'status' => $status]);
        }
    }

    public function test_revenue_leaves_out_what_was_not_paid(): void
    {
        $rows = app(RevenueService::class)->series(DateRange::preset('year'), 'year');

        $this->assertEquals([100, 1000, 1100], [$rows->sum('products'), $rows->sum('rentals'), $rows->sum('total')]);
    }

    public function test_every_report_opens_and_downloads(): void
    {
        $reports = collect(config('reports'))->flatMap(fn ($group) => array_keys($group));
        $this->assertGreaterThanOrEqual(26, $reports->count());

        foreach (['ADM', 'DIR'] as $type) {
            $this->actingAs($this->admin($type));

            foreach ($reports as $key) {
                $this->get(route('admin.report-center.show', $key))->assertOk();
                $this->assertStringContainsString('text/csv', $this->get(route('admin.report-center.csv', $key))->assertOk()->headers->get('content-type'));
            }
        }

        $this->assertStringStartsWith('%PDF', $this->get(route('admin.report-center.pdf', 'monthly-revenue'))->assertOk()->getContent());
        $this->get('/admin/report-center/unknown')->assertNotFound();
        $this->actingAs($this->customer())->get(route('admin.report-center.index'))->assertForbidden();
    }

    public function test_reports_can_be_filtered(): void
    {
        $this->actingAs($this->admin());

        $csv = $this->get(route('admin.report-center.csv', ['report' => 'reservations', 'reservation_status' => 'completed']))->streamedContent();
        $this->assertStringContainsString('1000.00', $csv);
        $this->assertStringNotContainsString('4000.00', $csv);
    }

    public function test_the_calendar_reports_overlapping_bookings(): void
    {
        $this->actingAs($this->admin());
        $month = ['year' => today()->year, 'month' => today()->month, 'facility' => $this->hall->id];

        $this->getJson(route('admin.facilities.calendar.data', $month))->assertOk()
            ->assertJsonCount(3, 'reservations')->assertJsonPath('conflicts.0.facility', 'Rolle Hall');
        $this->getJson(route('admin.facilities.calendar.data', $month + ['status' => 'canceled']))->assertOk()->assertJsonCount(1, 'reservations');
    }

    public function test_only_admins_set_a_facility_under_maintenance(): void
    {
        $url = route('admin.facilities.status', $this->hall);
        $data = ['status' => 'maintenance', 'status_note' => 'Open again in March'];

        $this->actingAs($this->admin('DIR'))->patch($url, $data);
        $this->assertSame('available', $this->hall->fresh()->status);

        $this->actingAs($this->admin())->patch($url, $data)->assertSessionHasNoErrors();
        $this->assertTrue($this->hall->fresh()->isUnderMaintenance());
        $this->get(route('admin.facilities.show', $this->hall->id))->assertOk()->assertSee('Open again in March');
        $this->actingAs($this->customer())->get('/user/facilities/rolle-hall')->assertOk()->assertSee('under maintenance');
    }
}
