<?php

namespace Tests\Feature;

use App\Actions\GenerateInvoices;
use App\Actions\RecordPayment;
use App\Actions\VoidPayment;
use App\Models\Floor;
use App\Models\Invoice;
use App\Models\Property;
use App\Models\Rental;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Tenant;
use App\Models\TransferProof;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TenantManagementTest extends TestCase
{
    use RefreshDatabase;

    private function world(): array
    {
        $p = Property::create(['name' => 'Kos A', 'slug' => 'a']);
        $owner = User::create(['name' => 'Pemilik', 'phone' => '6281200000040', 'role' => 'owner', 'password' => 'rahasia123']);
        $owner->properties()->attach($p->id);
        $f = Floor::create(['property_id' => $p->id, 'name' => 'Lantai 1']);
        $t = RoomType::create(['property_id' => $p->id, 'name' => 'Standar', 'capacity' => 2, 'rate_one' => 1500000, 'rate_two' => 2000000, 'deposit_amount' => 500000]);
        $r101 = Room::create(['property_id' => $p->id, 'floor_id' => $f->id, 'room_type_id' => $t->id, 'code' => '101', 'status' => 'available']);
        $r102 = Room::create(['property_id' => $p->id, 'floor_id' => $f->id, 'room_type_id' => $t->id, 'code' => '102', 'status' => 'available']);

        return [$p, $owner, $r101, $r102];
    }

    private function payload(Room $room, array $o = []): array
    {
        return $o + ['name' => 'Ahmad', 'phone' => '0812-1111-2222', 'room_id' => $room->id, 'occupants' => 1, 'start_date' => '2026-08-01', 'rate' => 1500000, 'deposit_amount' => 500000, 'create_account' => 1];
    }

    public function test_monthly_history_separates_late_payment_date_from_invoice_period(): void
    {
        [, $owner, $room] = $this->world();
        $this->actingAs($owner)->post(route('owner.tenants.store'), $this->payload($room, ['name'=>'Bobbi']))->assertSessionHasNoErrors();
        $rental = Rental::sole();
        $dec = Invoice::create(['rental_id'=>$rental->id,'kind'=>'monthly','number'=>'INV-DEC','period_start'=>'2026-12-25','period_end'=>'2027-01-24','due_date'=>'2026-12-25','rent_amount'=>1500000,'deposit_amount'=>0,'total_amount'=>1500000,'status'=>'unpaid']);
        $jan = Invoice::create(['rental_id'=>$rental->id,'kind'=>'monthly','number'=>'INV-JAN','period_start'=>'2027-01-25','period_end'=>'2027-02-24','due_date'=>'2027-01-25','rent_amount'=>1500000,'deposit_amount'=>0,'total_amount'=>1500000,'status'=>'unpaid']);
        app(RecordPayment::class)->handle($dec, ['paid_on'=>'2027-01-05','method'=>'cash'], $owner);
        $this->get(route('owner.tenants',['tab'=>'riwayat','bulan'=>'2026-12']))->assertOk()->assertSee('Bobbi')->assertSee('INV-DEC')->assertSee('Lunas terlambat')->assertSee('5 Jan 2027')->assertDontSee('INV-JAN');
        $this->get(route('owner.tenants',['tab'=>'riwayat','bulan'=>'2027-01']))->assertOk()->assertSee('INV-JAN')->assertSee('Desember 2026')->assertSee('5 Jan 2027')->assertDontSee('Lunas terlambat');
        $this->assertSame('unpaid', $jan->fresh()->status);
    }

    public function test_owner_records_an_existing_tenant(): void
    {
        [, $owner, $r101] = $this->world();
        $this->actingAs($owner);

        $this->post(route('owner.tenants.store'), $this->payload($r101, ['rate' => 1300000]))->assertSessionHasNoErrors()->assertSessionHas('credentials');

        $this->assertSame('occupied', $r101->fresh()->status);
        $this->assertDatabaseHas('tenants', ['phone' => '6281211112222', 'status' => 'active']);
        $this->assertDatabaseHas('rentals', ['rate' => 1300000, 'status' => 'active', 'billing_anchor_day' => 1]); // grandfathered rate + past start date
        $this->assertNotNull(User::where('phone', '6281211112222')->first()->password);   // random password issued
        $this->assertDatabaseCount('account_invitations', 0);
    }

    public function test_cannot_add_into_an_occupied_room_or_beyond_capacity(): void
    {
        [, $owner, $r101] = $this->world();
        $this->actingAs($owner);

        $this->post(route('owner.tenants.store'), $this->payload($r101))->assertSessionHasNoErrors();
        $this->post(route('owner.tenants.store'), $this->payload($r101, ['name' => 'Lain', 'phone' => '081299998888']))->assertSessionHasErrors('room_id');
        $this->assertDatabaseCount('tenants', 1);

        $single = RoomType::create(['property_id' => $r101->property_id, 'name' => 'Single', 'capacity' => 1, 'rate_one' => 1500000]);
        $r103 = Room::create(['property_id' => $r101->property_id, 'floor_id' => $r101->floor_id, 'room_type_id' => $single->id, 'code' => '103', 'status' => 'available']);
        $this->post(route('owner.tenants.store'), $this->payload($r103, ['name' => 'Dua', 'phone' => '081277776666', 'occupants' => 2]))->assertSessionHasErrors('room_id');
    }

    public function test_search_by_name_room_and_co_occupant_across_tabs(): void
    {
        [, $owner, $r101, $r102] = $this->world();
        $this->actingAs($owner);
        $this->post(route('owner.tenants.store'), $this->payload($r101, ['name' => 'Ahmad']));
        $this->post(route('owner.tenants.store'), $this->payload($r102, ['name' => 'Bayu', 'phone' => '081233334444', 'occupants' => 2, 'name_2' => 'Sinta', 'rate' => 2000000]));

        $this->get(route('owner.tenants'))->assertSee('Ahmad')->assertSee('Bayu');
        $this->get(route('owner.tenants', ['q' => 'bayu']))->assertSee('Bayu')->assertDontSee('Ahmad');
        $this->get(route('owner.tenants', ['q' => '101']))->assertSee('Ahmad')->assertDontSee('Bayu');
        $this->get(route('owner.tenants', ['q' => 'Sinta']))->assertSee('Bayu');
        $this->get(route('owner.tenants', ['q' => '0812-3333']))->assertDontSee('Ahmad'); // phone search ignores formatting only for digits
    }

    public function test_ending_a_rental_moves_the_tenant_to_alumni_and_frees_the_room(): void
    {
        [, $owner, $r101] = $this->world();
        $this->actingAs($owner);
        $this->post(route('owner.tenants.store'), $this->payload($r101));
        $tenant = Tenant::firstOrFail();

        $this->post(route('owner.tenants.end', $tenant), ['end_date' => '2026-11-10', 'room_status' => 'available', 'note' => 'pindah'])->assertSessionHasNoErrors();
        $this->post(route('owner.tenants.end', $tenant), ['end_date' => '2026-11-10', 'room_status' => 'available'])->assertNotFound(); // nothing left to end

        $this->assertSame('former', $tenant->fresh()->status);
        $this->assertSame('available', $r101->fresh()->status);
        $this->assertSame('ended', Rental::firstOrFail()->status);
        $this->assertSame('2026-11-10', Rental::firstOrFail()->end_date->toDateString());

        $this->get(route('owner.tenants'))->assertDontSee('Ahmad');
        $this->get(route('owner.tenants', ['tab' => 'alumni']))->assertSee('Ahmad');
        $this->get(route('owner.tenants', ['tab' => 'alumni', 'q' => '101']))->assertSee('Ahmad'); // still found by the room he lived in
        $this->get(route('owner.rooms.show', $r101))->assertSee('Ahmad')->assertSee('10 Nov 2026');
    }

    public function test_returning_alumnus_keeps_one_record_with_two_rentals(): void
    {
        [, $owner, $r101, $r102] = $this->world();
        $this->actingAs($owner);
        $this->post(route('owner.tenants.store'), $this->payload($r101));
        $this->post(route('owner.tenants.end', Tenant::firstOrFail()), ['end_date' => '2026-09-01', 'room_status' => 'available']);

        $this->post(route('owner.tenants.store'), $this->payload($r102, ['start_date' => '2026-10-01']))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('tenants', 1);
        $this->assertSame(2, Rental::count());
        $this->get(route('owner.tenants.show', Tenant::firstOrFail()))->assertSee('101')->assertSee('102');
    }

    public function test_tenant_with_running_rental_cannot_be_added_twice(): void
    {
        [, $owner, $r101, $r102] = $this->world();
        $this->actingAs($owner);
        $this->post(route('owner.tenants.store'), $this->payload($r101));

        $this->post(route('owner.tenants.store'), $this->payload($r102))->assertSessionHasErrors('room_id');
        $this->assertSame('available', $r102->fresh()->status);
    }

    public function test_other_property_tenant_is_not_visible(): void
    {
        [, $owner] = $this->world();
        $b = Property::create(['name' => 'Kos B', 'slug' => 'b']);
        $other = Tenant::create(['property_id' => $b->id, 'name' => 'Orang Lain', 'phone' => '6281888888888', 'status' => 'active']);

        $this->actingAs($owner)->get(route('owner.tenants.show', $other))->assertNotFound();
        $this->get(route('owner.tenants', ['q' => 'Orang']))->assertDontSee('Orang Lain');
    }

    public function test_account_can_be_created_later_for_a_tenant_without_one(): void
    {
        [, $owner, $r101] = $this->world();
        $this->actingAs($owner);
        $this->post(route('owner.tenants.store'), $this->payload($r101, ['create_account' => 0]));
        $tenant = Tenant::firstOrFail();
        $this->assertNull($tenant->user_id);

        $this->post(route('owner.tenants.invitation', $tenant))->assertSessionHas('credentials', fn ($c) => strlen($c['password']) === 10 && $c['reset'] === true);
        $this->assertNotNull($tenant->fresh()->user_id);
        $this->assertNotNull(User::find($tenant->fresh()->user_id)->password);
    }

    private function rateBill(Rental $rental, string $date, array $overrides = []): Invoice
    {
        return Invoice::create($overrides + [
            'property_id' => $rental->property_id,
            'rental_id' => $rental->id,
            'kind' => 'monthly',
            'number' => 'INV-RATE-'.$date,
            'period_start' => $date,
            'period_end' => Carbon::parse($date)->addMonthNoOverflow()->subDay()->toDateString(),
            'due_date' => $date,
            'rent_amount' => 2000000,
            'deposit_amount' => 0,
            'total_amount' => 2000000,
            'status' => 'unpaid',
        ]);
    }

    public function test_monthly_rate_edit_reprices_open_current_and_future_bills_only(): void
    {
        $this->travelTo(Carbon::parse('2026-12-23 10:00:00', 'Asia/Jakarta'));
        [, $owner, $room] = $this->world();
        Http::fake();
        $this->actingAs($owner)->post(route('owner.tenants.store'), $this->payload($room, [
            'occupants' => 2, 'name_2' => 'Teman', 'rate' => 2000000,
            'start_date' => '2026-10-23', 'next_due_date' => '2027-02-23',
        ]))->assertSessionHasNoErrors();
        $rental = Rental::sole();
        $tenant = $rental->tenant;
        $olderDebt = $this->rateBill($rental, '2026-10-23');
        $november = $this->rateBill($rental, '2026-11-23');
        $paid = app(RecordPayment::class)->handle($november, ['method' => 'transfer', 'paid_on' => '2026-11-23'], $owner);
        $receipt = $paid->receipt;
        $december = $this->rateBill($rental, '2026-12-23');
        $january = $this->rateBill($rental, '2027-01-23');

        $payload = $this->payload($room, ['occupants' => 1, 'name_2' => '', 'rate' => 1500000, 'start_date' => '2026-10-23']);
        $this->put(route('owner.tenants.update', $tenant), $payload)
            ->assertSessionHasNoErrors()->assertSessionHas('ok', fn ($v) => str_contains($v, '2 tagihan'));
        $this->assertSame(1500000, (int) $rental->fresh()->rate);
        $this->assertSame(1, $rental->fresh()->occupants);
        foreach ([$december, $january] as $bill) {
            $this->assertDatabaseHas('invoices', ['id' => $bill->id, 'number' => $bill->number, 'rent_amount' => 1500000, 'total_amount' => 1500000, 'status' => 'unpaid']);
        }
        $this->assertDatabaseHas('invoices', ['id' => $olderDebt->id, 'total_amount' => 2000000, 'status' => 'unpaid']);
        $this->assertDatabaseHas('invoices', ['id' => $november->id, 'total_amount' => 2000000, 'status' => 'paid']);
        $this->assertDatabaseHas('payments', ['id' => $paid->id, 'amount' => 2000000]);
        $this->assertDatabaseHas('receipts', ['id' => $receipt->id, 'number' => $receipt->number, 'token' => $receipt->token]);

        // Both admin and tenant see the updated amount, and the next receipt uses it.
        $this->get(route('owner.billing', ['q' => $december->number]))->assertOk()->assertSee('Rp 1.500.000');
        $this->actingAs($tenant->user)->get(route('tenant.bills'))->assertOk()->assertSee('Rp 1.500.000');
        $this->actingAs($owner)->post(route('owner.billing.pay', $december), ['method' => 'cash', 'paid_on' => '2026-12-23'])->assertSessionHas('ok');
        $this->assertDatabaseHas('payments', ['invoice_id' => $december->id, 'amount' => 1500000]);
        $this->assertDatabaseCount('receipts', 2);
        $this->get(route('receipt.show', $december->fresh()->payment->receipt->token))->assertOk()->assertSee('Rp 1.500.000');
        $this->get(route('receipt.show', $receipt->token))->assertOk()->assertSee('Rp 2.000.000');

        // New invoices continue to follow the rental rate.
        $rental->update(['next_due_date' => '2027-02-23']);
        $this->travelTo(Carbon::parse('2027-02-20 10:00:00', 'Asia/Jakarta'));
        $this->assertSame(1, app(GenerateInvoices::class)->run($rental->property_id));
        $this->assertSame(1500000, (int) $rental->invoices()->whereDate('period_start', '2027-02-23')->sole()->total_amount);
        Http::assertNothingSent();
    }

    public function test_resaving_existing_rate_repairs_stale_bill_and_preserves_locked_history(): void
    {
        $this->travelTo(Carbon::parse('2026-12-23 10:00:00', 'Asia/Jakarta'));
        [, $owner, $room] = $this->world();
        Http::fake();
        $this->actingAs($owner)->post(route('owner.tenants.store'), $this->payload($room, [
            'rate' => 1500000, 'start_date' => '2026-12-01', 'next_due_date' => '2027-05-01',
        ]))->assertSessionHasNoErrors();
        $rental = Rental::sole();
        $tenant = $rental->tenant;
        $first = $this->rateBill($rental, '2026-12-01', ['kind' => 'first', 'deposit_amount' => 500000, 'total_amount' => 2500000]);
        $pending = $this->rateBill($rental, '2027-01-01');
        $proof = TransferProof::create(['property_id' => $rental->property_id, 'invoice_id' => $pending->id, 'submitted_by' => $tenant->user_id, 'path' => 'test-proof.png']);
        $reversed = $this->rateBill($rental, '2027-02-01');
        $payment = app(RecordPayment::class)->handle($reversed, ['method' => 'cash', 'paid_on' => '2026-12-23'], $owner);
        app(VoidPayment::class)->handle($payment, 'Salah input', $owner);
        $reversed->refresh();
        $void = $this->rateBill($rental, '2027-03-01', ['status' => 'void']);
        $paid = $this->rateBill($rental, '2027-04-01', ['status' => 'paid']);

        $payload = $this->payload($room, ['rate' => 1500000, 'start_date' => '2026-12-01']);
        $this->put(route('owner.tenants.update', $tenant), $payload)->assertSessionHasNoErrors()
            ->assertSessionHas('ok', fn ($v) => str_contains($v, '1 tagihan periode') && str_contains($v, '2 tagihan tidak diubah'));
        $this->assertDatabaseHas('invoices', ['id' => $first->id, 'rent_amount' => 1500000, 'deposit_amount' => 500000, 'total_amount' => 2000000]);
        foreach ([$pending, $reversed, $void, $paid] as $bill) {
            $this->assertDatabaseHas('invoices', ['id' => $bill->id, 'total_amount' => 2000000, 'status' => $bill->status]);
        }
        $this->assertSame('pending', $proof->fresh()->status);
        $this->assertNotNull($payment->fresh()->voided_at);

        // Once rejected and no payment exists, the pending bill can be corrected on resave.
        $proof->update(['status' => 'rejected', 'open_slot' => null, 'reason' => 'Nominal keliru']);
        $this->put(route('owner.tenants.update', $tenant), $payload)->assertSessionHasNoErrors();
        $this->assertSame(1500000, (int) $pending->fresh()->total_amount);
        $this->assertSame('rejected', $proof->fresh()->status);
        $this->assertSame(2000000, (int) $reversed->fresh()->total_amount);
        Http::assertNothingSent();
    }

    public function test_daily_bill_does_not_get_replaced_by_monthly_rate_logic(): void
    {
        $this->travelTo(Carbon::parse('2026-12-23 10:00:00', 'Asia/Jakarta'));
        [, $owner, $room] = $this->world();
        $this->actingAs($owner)->post(route('owner.tenants.store'), $this->payload($room, [
            'mode' => 'daily', 'rate' => 150000, 'start_date' => '2026-12-23', 'end_date' => '2026-12-26',
        ]))->assertSessionHasNoErrors();
        $rental = Rental::sole();
        $bill = $this->rateBill($rental, '2026-12-23', ['kind' => 'daily', 'rent_amount' => 450000, 'total_amount' => 450000]);
        $this->put(route('owner.tenants.update', $rental->tenant), $this->payload($room, [
            'mode' => 'daily', 'rate' => 200000, 'start_date' => '2026-12-23', 'end_date' => '2026-12-26',
        ]))->assertSessionHasNoErrors();
        $this->assertSame(450000, (int) $bill->fresh()->total_amount);
    }

    public function test_tenant_role_is_forbidden(): void
    {
        $this->world();
        $u = User::create(['name' => 'T', 'phone' => '6281200000050', 'role' => 'tenant', 'password' => 'rahasia123']);
        $this->actingAs($u)->get(route('owner.tenants'))->assertForbidden();
    }
}
