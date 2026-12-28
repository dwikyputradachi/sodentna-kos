<?php

namespace Tests\Feature;

use App\Actions\GenerateInvoices;
use App\Actions\RecordPayment;
use App\Models\Checkout;
use App\Models\CheckoutDamage;
use App\Models\DepositSettlement;
use App\Models\Floor;
use App\Models\Invoice;
use App\Models\MaintenanceRecord;
use App\Models\MessageLog;
use App\Models\Property;
use App\Models\Rental;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Finance\Ledger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function world(): array
    {
        $p = Property::create(['name' => 'Kos A', 'slug' => 'a', 'address' => 'Jl. A']);
        $owner = User::create(['name' => 'Pemilik', 'phone' => '6281200000130', 'role' => 'owner', 'password' => 'rahasia123']);
        $owner->properties()->attach($p->id);
        $f = Floor::create(['property_id' => $p->id, 'name' => 'Lantai 1']);
        $t = RoomType::create(['property_id' => $p->id, 'name' => 'Standar', 'capacity' => 2, 'rate_one' => 1500000, 'rate_two' => 2000000, 'deposit_amount' => 500000]);
        $room = Room::create(['property_id' => $p->id, 'floor_id' => $f->id, 'room_type_id' => $t->id, 'code' => '101', 'status' => 'occupied']);
        [$tenant, $rental] = $this->tenantIn($p, $room, 'Alma Rikhafinata', '6281300000101');

        return [$p, $owner, $room, $tenant, $rental, $f, $t];
    }

    private function tenantIn(Property $p, Room $room, string $name, string $phone, string $status = 'active'): array
    {
        $tenant = Tenant::create(['property_id' => $p->id, 'name' => $name, 'phone' => $phone, 'id_number' => '3171000000000001', 'status' => $status === 'ended' ? 'former' : 'active']);
        $rental = Rental::create(['property_id' => $p->id, 'tenant_id' => $tenant->id, 'room_id' => $room->id, 'mode' => 'monthly', 'occupants' => 1, 'start_date' => '2026-08-05',
            'end_date' => $status === 'ended' ? '2026-10-31' : null, 'rate' => 1500000, 'deposit_amount' => 500000, 'billing_anchor_day' => 5, 'status' => $status]);

        return [$tenant, $rental];
    }

    private function invoice(Rental $r, string $due, int $rent = 1500000, int $deposit = 0, string $kind = 'monthly'): Invoice
    {
        return Invoice::create(['property_id' => $r->property_id, 'rental_id' => $r->id, 'number' => 'INV-T-' . random_int(10000, 99999), 'kind' => $kind, 'period_start' => $due,
            'period_end' => Carbon::parse($due)->addMonth()->subDay()->toDateString(), 'due_date' => $due, 'rent_amount' => $rent, 'deposit_amount' => $deposit,
            'total_amount' => $rent + $deposit, 'status' => 'unpaid']);
    }

    private function finish(array $o = []): array
    {
        return $o + ['end_date' => '2026-11-20', 'settled_on' => '2026-11-20', 'room_status' => 'available', 'method' => 'transfer'];
    }

    private function begin(User $owner, Tenant $tenant): Checkout
    {
        $this->actingAs($owner)->post(route('owner.checkout.start', $tenant));

        return Checkout::firstOrFail();
    }

    public function test_the_example_from_bu_Pengelola_damage_50k_refunds_450k(): void
    {
        [, $owner, $room, $tenant, $rental] = $this->world();
        $c = $this->begin($owner, $tenant);
        $this->post(route('owner.checkout.damage.add', $c), ['description' => 'Dinding dilubangi', 'cost' => 50000])->assertSessionHasNoErrors();
        $this->post(route('owner.checkout.finalize', $c), $this->finish())->assertSessionHasNoErrors()->assertSessionHas('ok');

        $s = DepositSettlement::firstOrFail();
        $this->assertSame([500000, 50000, 450000, 0, 'transfer'], [(int) $s->deposit_amount, (int) $s->deducted, (int) $s->refund, (int) $s->shortfall, $s->method]);
        $this->assertMatchesRegularExpression('#^\d{3}/KSA-K/\d{2}/\d{4}$#', $s->number);
        $this->assertSame(['ended', 'available', 'former', 'done'], [$rental->fresh()->status, $room->fresh()->status, $tenant->fresh()->status, $c->fresh()->status]);
        $this->assertSame('2026-11-20', $rental->fresh()->end_date->toDateString());
    }

    public function test_damage_above_the_deposit_is_shown_as_shortfall_and_never_refunds_less_than_zero(): void
    {
        [, $owner, , $tenant] = $this->world();
        $c = $this->begin($owner, $tenant);
        $this->post(route('owner.checkout.damage.add', $c), ['description' => 'Pintu rusak', 'cost' => 600000]);
        $this->get(route('owner.checkout.show', $c))->assertSee('melebihi deposit');

        $this->post(route('owner.checkout.finalize', $c), $this->finish(['method' => null]))->assertSessionHasNoErrors(); // nothing to refund: no method needed
        $s = DepositSettlement::firstOrFail();
        $this->assertSame([500000, 0, 100000, null], [(int) $s->deducted, (int) $s->refund, (int) $s->shortfall, $s->method]);

        $this->get(route('owner.checkout.pdf', $c))->assertOk()->assertDownload('Penyelesaian-Kamar-'.$c->id.'.pdf');
        auth()->logout();
        $pdf = $this->get(route('receipt.deposit.pdf', $s->token))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->get('/kuitansi-deposit/' . $s->token)->assertOk()->assertSee('melebihi deposit');
    }

    public function test_unpaid_deposit_is_not_refunded(): void
    {
        [$p, $owner, , $tenant, $rental] = $this->world();
        $this->invoice($rental, '2026-11-05', 1500000, 500000, 'first');
        $c = $this->begin($owner, $tenant);
        $this->assertSame(0, $c->fresh()->calc()['deposit']);
        $this->assertSame(0, Ledger::depositHeld($p->id, Carbon::today('Asia/Jakarta')));
        $this->post(route('owner.checkout.finalize', $c), $this->finish(['ack_arrears'=>1,'method'=>null]))->assertSessionHas('ok');
        $this->assertSame(0, (int) DepositSettlement::sole()->refund);
        $this->expectException(\DomainException::class);
        app(RecordPayment::class)->handle(Invoice::sole(), ['paid_on'=>'2026-11-20','method'=>'cash'], $owner);
    }

    public function test_owner_may_waive_damage_and_record_actual_refund_with_reason(): void
    {
        [, $owner, , $tenant] = $this->world();
        $c = $this->begin($owner, $tenant);
        $this->post(route('owner.checkout.damage.add', $c), ['description'=>'Lampu','cost'=>45000]);
        $this->post(route('owner.checkout.finalize', $c), $this->finish(['refund_amount'=>500000]))->assertSessionHas('err');
        $this->post(route('owner.checkout.finalize', $c), $this->finish(['refund_amount'=>510000,'adjustment_note'=>'Salah nominal']))->assertSessionHas('err');
        $this->post(route('owner.checkout.finalize', $c), $this->finish(['refund_amount'=>500000,'adjustment_note'=>'Ditanggung kos']))->assertSessionHas('ok');
        $s = DepositSettlement::sole();
        $this->assertSame([500000,0,'Ditanggung kos'], [(int) $s->refund,(int) $s->deducted,$s->adjustment_note]);
        $this->assertSame(500000, $c->fresh()->calc()['refund']);
    }

    public function test_stale_deposit_preview_cannot_finalize_after_damage_changes(): void
    {
        [, $owner, , $tenant] = $this->world();
        $c = $this->begin($owner, $tenant);
        $this->post(route('owner.checkout.damage.add', $c), ['description'=>'Lampu','cost'=>45000]);
        $this->post(route('owner.checkout.finalize', $c), $this->finish(['expected_deposit'=>500000,'expected_damage'=>0]))->assertSessionHas('err');
        $this->assertDatabaseCount('deposit_settlements', 0);
    }

    public function test_manual_opening_deposit_can_be_corrected_before_settlement(): void
    {
        [, $owner, , $tenant, $rental] = $this->world();
        $c = $this->begin($owner, $tenant);
        $this->post(route('owner.checkout.finalize', $c), $this->finish(['deposit_received'=>400000,'adjustment_note'=>'Saldo awal berdasarkan catatan lama']))->assertSessionHas('ok');
        $this->assertSame(400000, (int) DepositSettlement::sole()->refund);
        $this->assertSame(400000, (int) $rental->fresh()->deposit_amount);
    }

    public function test_starting_is_idempotent_and_stops_new_invoices(): void
    {
        [, $owner, , $tenant, $rental] = $this->world();
        $rental->update(['next_due_date' => '2026-11-23']);

        $this->actingAs($owner)->post(route('owner.checkout.start', $tenant));
        $this->post(route('owner.checkout.start', $tenant)); // double click

        $this->assertSame(1, Checkout::count());
        $this->assertSame('pending_checkout', $rental->fresh()->status);
        $this->assertSame(0, app(GenerateInvoices::class)->run());
    }

    public function test_cancelling_restores_the_rental(): void
    {
        [, $owner, , $tenant, $rental] = $this->world();
        $c = $this->begin($owner, $tenant);
        $this->post(route('owner.checkout.damage.add', $c), ['description' => 'x', 'cost' => 1000]);

        $this->post(route('owner.checkout.cancel', $c))->assertRedirect(route('owner.tenants.show', $tenant->id));
        $this->assertSame('active', $rental->fresh()->status);
        $this->assertSame([0, 0], [Checkout::count(), CheckoutDamage::count()]);
    }

    public function test_only_tenant_negligence_tickets_can_be_imported_and_only_once(): void
    {
        [$p, $owner, $room, $tenant, $rental] = $this->world();
        $mk = fn (string $title, string $cause, int $cost, string $status = 'done') => MaintenanceRecord::create(['property_id' => $p->id, 'room_id' => $room->id, 'rental_id' => $rental->id,
            'title' => $title, 'category' => 'Lainnya', 'reported_on' => '2026-11-10', 'cause' => $cause, 'cost' => $cost, 'status' => $status]);
        $mine = $mk('Kaca pecah', 'tenant', 80000);
        $wear = $mk('AC aus', 'normal_wear', 30000);
        $cancelled = $mk('Salah catat', 'tenant', 10000, 'cancelled');
        $c = $this->begin($owner, $tenant);

        $this->post(route('owner.checkout.damage.tickets', $c), ['tickets' => [$mine->id, $wear->id, $cancelled->id]])->assertSessionHas('ok');
        $this->post(route('owner.checkout.damage.tickets', $c), ['tickets' => [$mine->id]])->assertSessionHas('err');

        $this->assertSame(1, CheckoutDamage::count());
        $this->assertSame($mine->id, CheckoutDamage::firstOrFail()->maintenance_record_id);
        $this->assertSame(80000, $c->fresh()->load('rental', 'damages')->calc()['damage']);
    }

    public function test_unpaid_bills_need_confirmation_and_future_bills_are_cancelled(): void
    {
        [, $owner, , $tenant, $rental] = $this->world();
        $old = $this->invoice($rental, '2026-11-10');
        $future = $this->invoice($rental, '2026-12-05');
        $c = $this->begin($owner, $tenant);

        $this->post(route('owner.checkout.finalize', $c), $this->finish())->assertSessionHas('err', fn ($m) => str_contains($m, 'tagihan'));
        $this->assertSame('draft', $c->fresh()->status);

        $this->post(route('owner.checkout.finalize', $c), $this->finish(['ack_arrears' => 1]))->assertSessionHas('ok');
        $this->assertSame('unpaid', $old->fresh()->status);                   // arrears stay visible
        $this->assertSame(['void', 'Sewa berakhir'], [$future->fresh()->status, $future->fresh()->void_reason]);
    }

    public function test_finishing_twice_or_editing_afterwards_is_refused(): void
    {
        [, $owner, , $tenant] = $this->world();
        $c = $this->begin($owner, $tenant);
        $dm = CheckoutDamage::create(['property_id' => $c->property_id, 'checkout_id' => $c->id, 'description' => 'x', 'cost' => 5000]);

        $this->post(route('owner.checkout.finalize', $c), $this->finish())->assertSessionHas('ok');
        $this->post(route('owner.checkout.finalize', $c), $this->finish())->assertSessionHas('err');
        $this->post(route('owner.checkout.damage.add', $c), ['description' => 'y', 'cost' => 1000])->assertSessionHas('err');
        $this->delete(route('owner.checkout.damage.remove', [$c, $dm]))->assertSessionHas('err');
        $this->post(route('owner.checkout.cancel', $c))->assertSessionHas('err');

        $this->assertSame(1, DepositSettlement::count());
        $this->assertSame(1, CheckoutDamage::count());
    }

    public function test_the_refund_is_cash_out_not_an_expense_and_the_deduction_moves_no_cash(): void
    {
        [$p, $owner, , $tenant, $rental] = $this->world();
        app(RecordPayment::class)->handle($this->invoice($rental, '2026-11-05', 1500000, 500000, 'first'), ['paid_on' => '2026-11-05', 'method' => 'transfer'], $owner);
        $c = $this->begin($owner, $tenant);
        $this->post(route('owner.checkout.damage.add', $c), ['description' => 'Dinding dilubangi', 'cost' => 50000]);
        $this->post(route('owner.checkout.finalize', $c), $this->finish());

        $st = Ledger::statement($p->id, Carbon::parse('2026-11-01', 'Asia/Jakarta'), Carbon::parse('2026-11-30', 'Asia/Jakarta'));
        $t = $st['totals'];
        $this->assertSame([1500000, 500000, 0, 450000, 50000], [$t['rent'], $t['deposit'], $t['expense'], $t['refund'], $t['other']]);
        $this->assertSame([2000000, 450000, 1550000, 1550000], [$t['in'], $t['out'], $st['closing'], $t['operating']]); // cash kept = deposit part not refunded
        $deduction = $st['entries']->firstWhere('kind', 'deduction');
        $this->assertSame([0, 0, 50000], [$deduction['in'], $deduction['out'], $deduction['income']]);

        $this->assertSame(500000, Ledger::depositHeld($p->id, Carbon::parse('2026-11-19', 'Asia/Jakarta')));
        $this->assertSame(0, Ledger::depositHeld($p->id, Carbon::parse('2026-11-20', 'Asia/Jakarta')));
        $this->get(route('owner.finance'))->assertSee('Pengembalian deposit')->assertSee('Rp 450.000');
    }

    public function test_refund_receipt_is_public_without_private_data_and_can_be_sent_on_whatsapp(): void
    {
        [, $owner, , $tenant] = $this->world();
        $c = $this->begin($owner, $tenant);
        $this->post(route('owner.checkout.damage.add', $c), ['description' => 'Dinding dilubangi', 'cost' => 50000]);
        $this->post(route('owner.checkout.finalize', $c), $this->finish());
        $s = DepositSettlement::firstOrFail();

        $this->post(route('owner.checkout.send', $c))->assertRedirectContains('https://wa.me/6281300000101?text=')->assertRedirectContains('450.000');
        $log = MessageLog::firstOrFail();
        $this->assertSame(['refund', 'opened'], [$log->kind, $log->status]);
        $this->assertStringContainsString('/kuitansi-deposit/' . $s->token, $log->body);

        $this->get(route('owner.checkout.pdf', $c))->assertOk()->assertDownload('Penyelesaian-Kamar-'.$c->id.'.pdf');
        auth()->logout();
        $pdf = $this->get(route('receipt.deposit.pdf', $s->token))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->get('/kuitansi-deposit/' . $s->token)->assertOk()->assertSee('KUITANSI PENGEMBALIAN DEPOSIT')->assertSee($s->number)->assertSee('Dinding dilubangi')->assertSee('Rp 450.000')
            ->assertDontSee('6281300000101')->assertDontSee('3171000000000001');
        $this->get('/kuitansi-deposit/salah')->assertNotFound();
    }

    public function test_deposit_page_states_and_settling_someone_who_already_left(): void
    {
        [$p, $owner, , $tenant, , $f, $type] = $this->world();
        $room2 = Room::create(['property_id' => $p->id, 'floor_id' => $f->id, 'room_type_id' => $type->id, 'code' => '102', 'status' => 'available']);
        [$gone, $goneRental] = $this->tenantIn($p, $room2, 'Budi Santoso', '6281300000202', 'ended');
        $this->actingAs($owner);

        $this->get(route('owner.deposits'))->assertOk()->assertSee('Alma Rikhafinata')->assertDontSee('Budi Santoso');
        $this->get(route('owner.deposits', ['tab' => 'belum']))->assertSee('Budi Santoso')->assertSee('Selesaikan deposit');

        $this->post(route('owner.checkout.start', $gone));
        $c = Checkout::where('rental_id', $goneRental->id)->firstOrFail();
        $this->assertSame('ended', $goneRental->fresh()->status);                  // starting does not reopen the rental
        $this->post(route('owner.checkout.finalize', $c), $this->finish(['end_date' => '2026-10-31']))->assertSessionHasNoErrors();

        $this->assertSame(['ended', 'available'], [$goneRental->fresh()->status, $room2->fresh()->status]);
        $this->assertSame(500000, (int) DepositSettlement::firstOrFail()->refund);
        $this->get(route('owner.deposits', ['tab' => 'selesai']))->assertSee('Budi Santoso')->assertSee('Dikembalikan');
    }

    public function test_quick_end_leaves_the_deposit_unsettled(): void
    {
        [, $owner, , $tenant] = $this->world();
        $this->actingAs($owner)->post(route('owner.tenants.end', $tenant), ['end_date' => '2026-11-20', 'room_status' => 'available']);

        $this->get(route('owner.deposits', ['tab' => 'belum']))->assertSee('Alma Rikhafinata')->assertSee('Belum diselesaikan');
    }

    public function test_inspection_notes_and_private_photo(): void
    {
        Storage::fake();
        [, $owner, , $tenant] = $this->world();
        $c = $this->begin($owner, $tenant);

        $this->put(route('owner.checkout.inspection', $c), ['inspection_date' => '2026-11-20', 'condition_notes' => 'Kamar bersih', 'photo' => UploadedFile::fake()->create('k.jpg', 50, 'image/jpeg')])->assertSessionHasNoErrors();
        $c->refresh();
        $this->assertSame('Kamar bersih', $c->condition_notes);
        Storage::assertExists($c->photos[0]);
        $this->get(route('owner.checkout.photo', [$c, 0]))->assertOk();
        auth()->logout();
        $this->get(route('owner.checkout.photo', [$c, 0]))->assertRedirect(route('login'));
    }

    public function test_isolation_and_roles(): void
    {
        [, $owner, , $tenant] = $this->world();
        $b = Property::create(['name' => 'Kos B', 'slug' => 'b']);
        $f = Floor::create(['property_id' => $b->id, 'name' => 'L1']);
        $t = RoomType::create(['property_id' => $b->id, 'name' => 'B', 'capacity' => 1, 'rate_one' => 1]);
        $room = Room::create(['property_id' => $b->id, 'floor_id' => $f->id, 'room_type_id' => $t->id, 'code' => '901', 'status' => 'occupied']);
        [, $otherRental] = $this->tenantIn($b, $room, 'Orang Lain', '6281999999999');
        $other = Checkout::create(['property_id' => $b->id, 'rental_id' => $otherRental->id, 'status' => 'draft', 'planned_end' => '2026-11-20']);

        $this->actingAs($owner);
        $this->get(route('owner.checkout.show', $other))->assertNotFound();
        $this->post(route('owner.checkout.finalize', $other), $this->finish())->assertNotFound();
        $this->get(route('owner.deposits'))->assertDontSee('Orang Lain');

        auth()->logout();
        $u = User::create(['name' => 'T', 'phone' => '6281200000140', 'role' => 'tenant', 'password' => 'rahasia123']);
        $this->actingAs($u)->get(route('owner.deposits'))->assertForbidden();
    }
}
