<?php

namespace Tests\Feature;

use App\Models\Checkout;
use App\Models\Floor;
use App\Models\Invoice;
use App\Models\Property;
use App\Models\Rental;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerDailyTasksTest extends TestCase
{
    use RefreshDatabase;

    private Room $room;

    private Rental $lease;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-21 10:00:00', 'Asia/Jakarta'));
        $property = Property::create(['slug' => 'contoh', 'name' => 'Contoh']);
        $user = User::create(['role' => 'owner', 'name' => 'Pengelola', 'phone' => '6281211110000', 'password' => 'example-test']);
        $user->properties()->attach($property->id);
        $this->actingAs($user);
        $floor = Floor::create(['name' => 'Lantai 1']);
        $type = RoomType::create(['name' => 'Standar', 'capacity' => 2, 'rate_one' => 1500000, 'rate_two' => 2000000, 'deposit_amount' => 500000]);
        $this->room = Room::create(['floor_id' => $floor->id, 'room_type_id' => $type->id, 'code' => '02', 'status' => 'occupied']);
        $tenant = Tenant::create(['name' => "A'yu", 'phone' => '6281200001111', 'id_number' => '1234567', 'status' => 'active']);
        $this->lease = Rental::create(['tenant_id' => $tenant->id, 'room_id' => $this->room->id, 'mode' => 'monthly', 'occupants' => 2, 'start_date' => '2026-11-01', 'rate' => 2000000, 'deposit_amount' => 500000, 'billing_anchor_day' => 1, 'next_due_date' => '2027-01-01', 'status' => 'active']);
    }

    private function makeBill(string $day): Invoice
    {
        return Invoice::create(['rental_id' => $this->lease->id, 'kind' => 'monthly', 'number' => 'INV-'.$day, 'period_start' => $day, 'period_end' => Carbon::parse($day)->addDays(29), 'due_date' => $day, 'rent_amount' => 2000000, 'deposit_amount' => 0, 'total_amount' => 2000000, 'status' => 'unpaid']);
    }

    public function test_bill_and_month_shortcuts_use_the_right_invoice_and_period(): void
    {
        $near = $this->makeBill('2026-12-24');
        $late = $this->makeBill('2026-11-21');
        $this->get(route('owner.dashboard', ['month' => 2, 'year' => 2026]))->assertOk()->assertSee('bulan=2026-02')->assertSee('#tagihan-'.$near->id)->assertSee('#tagihan-'.$late->id);
        $this->get(route('owner.billing', ['waktu' => 'h3']))->assertOk()->assertSee($near->number)->assertDontSee($late->number);
        $this->get(route('owner.billing', ['tab' => 'semua', 'pilih' => $late->id, 'q' => $late->number]))->assertOk()->assertSee($late->number)->assertDontSee($near->number);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_viewing_checkout_choices_does_not_start_checkout(): void
    {
        $this->get(route('owner.rooms', ['tugas' => 'keluar']))->assertOk()->assertSee('Periksa sewa')->assertSee('#keluar')->assertDontSee('Isi kamar');
        $this->get(route('owner.tenants.show', $this->lease->tenant_id))->assertOk()->assertSee('ubah jumlah penghuni')->assertDontSee('1234567');
        $this->assertSame('active', $this->lease->fresh()->status);
        $this->assertDatabaseCount('checkouts', 0);
    }

    public function test_early_move_out_and_replacement_keep_separate_records(): void
    {
        $future = $this->makeBill('2027-01-01');
        $this->post(route('owner.checkout.start', $this->lease->tenant_id))->assertSessionHasNoErrors();
        $checkout = Checkout::firstOrFail();
        $this->post(route('owner.checkout.damage.add', $checkout), ['description' => 'Perbaikan kunci', 'cost' => 50000])->assertSessionHasNoErrors();
        $this->post(route('owner.checkout.finalize', $checkout), ['method' => 'cash', 'end_date' => '2026-12-21', 'settled_on' => '2026-12-21', 'room_status' => 'available'])->assertSessionHas('ok');
        $this->assertSame(450000, (int) $checkout->fresh()->settlement->refund);
        $this->assertSame('void', $future->fresh()->status);
        $this->get(route('owner.checkout.show', $checkout))->assertOk()->assertSee('Tambah penghuni baru')->assertSee('kamar='.$this->room->id);
        $this->travelTo(Carbon::parse('2026-12-22 11:00', 'Asia/Jakarta'));
        $this->post(route('owner.tenants.store'), ['name' => 'Pengganti', 'phone' => '081255552222', 'room_id' => $this->room->id, 'occupants' => 1, 'rate' => 1500000, 'deposit_amount' => 500000, 'start_date' => '2026-12-22', 'next_due_date' => '2027-01-22', 'mode' => 'monthly'])->assertSessionHasNoErrors();
        $this->assertSame('ended', $this->lease->fresh()->status);
        $this->assertSame("A'yu", $this->lease->fresh()->tenant->name);
        $this->assertSame('Pengganti', Rental::where('status', 'active')->sole()->tenant->name);
        $this->get(route('owner.checkout.show', $checkout))->assertOk()->assertDontSee('Tambah penghuni baru');
    }

    public function test_selected_room_needs_to_be_vacant(): void
    {
        $url = route('owner.tenants.create', ['kamar' => $this->room->id]);
        $this->get($url)->assertOk()->assertDontSee('x-init="sync()"', false);
        $this->room->update(['status' => 'available']);
        $this->get($url)->assertOk()->assertSee('x-init="sync()"', false);
    }
}
