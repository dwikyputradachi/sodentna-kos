<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Floor;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\MaintenanceRecord;
use App\Models\Property;
use App\Models\Rental;
use App\Models\Room;
use App\Models\RoomStatusLog;
use App\Models\RoomType;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Finance\Ledger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MaintenanceInventoryTest extends TestCase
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
        $p = Property::create(['name' => 'Kos A', 'slug' => 'a']);
        $owner = User::create(['name' => 'Pemilik', 'phone' => '6281200000120', 'role' => 'owner', 'password' => 'rahasia123']);
        $owner->properties()->attach($p->id);
        $f = Floor::create(['property_id' => $p->id, 'name' => 'Lantai 1']);
        $t = RoomType::create(['property_id' => $p->id, 'name' => 'Standar', 'capacity' => 2, 'rate_one' => 1500000, 'rate_two' => 2000000, 'deposit_amount' => 500000]);
        $occupied = Room::create(['property_id' => $p->id, 'floor_id' => $f->id, 'room_type_id' => $t->id, 'code' => '101', 'status' => 'occupied']);
        $vacant = Room::create(['property_id' => $p->id, 'floor_id' => $f->id, 'room_type_id' => $t->id, 'code' => '102', 'status' => 'available']);
        [$tenant, $rental, $tUser] = $this->tenantIn($p, $occupied, 'Alma Rikhafinata', '6281300000101');

        return [$p, $owner, $occupied, $vacant, $tenant, $rental, $tUser];
    }

    private function tenantIn(Property $p, Room $room, string $name, string $phone): array
    {
        $user = User::create(['name' => $name, 'phone' => $phone, 'role' => 'tenant', 'password' => 'rahasia123']);
        $tenant = Tenant::create(['property_id' => $p->id, 'user_id' => $user->id, 'name' => $name, 'phone' => $phone, 'status' => 'active']);
        $rental = Rental::create(['property_id' => $p->id, 'tenant_id' => $tenant->id, 'room_id' => $room->id, 'mode' => 'monthly', 'occupants' => 1,
            'start_date' => '2026-08-05', 'rate' => 1500000, 'deposit_amount' => 500000, 'billing_anchor_day' => 5, 'status' => 'active']);

        return [$tenant, $rental, $user];
    }

    private function ticket(array $o = []): array
    {
        return $o + ['rid' => 'r' . random_int(1000, 99999), 'title' => 'Lampu kamar mati', 'category' => 'Lampu', 'severity' => 'low', 'cause' => 'unknown', 'reported_on' => '2026-11-18'];
    }

    private function item(Property $p, string $name = 'Lampu LED 12W', int $stock = 9, int $min = 5): InventoryItem
    {
        return InventoryItem::create(['property_id' => $p->id, 'name' => $name, 'unit' => 'pcs', 'stock' => $stock, 'min_stock' => $min]);
    }

    public function test_ticket_remembers_who_lived_there_and_shows_in_room_and_tenant_history(): void
    {
        [, $owner, $occupied, $vacant, $tenant, $rental] = $this->world();
        $this->actingAs($owner);

        $this->post(route('owner.maintenance.store'), $this->ticket(['room_id' => $occupied->id]))->assertSessionHasNoErrors();
        $this->post(route('owner.maintenance.store'), $this->ticket(['room_id' => $vacant->id, 'title' => 'Cat dinding mengelupas']))->assertSessionHasNoErrors();

        $this->assertSame($rental->id, MaintenanceRecord::where('room_id', $occupied->id)->firstOrFail()->rental_id);
        $this->assertNull(MaintenanceRecord::where('room_id', $vacant->id)->firstOrFail()->rental_id);

        $this->get(route('owner.rooms.show', $occupied))->assertSee('Lampu kamar mati')->assertSee('Lampu × 1');
        $this->get(route('owner.tenants.show', $tenant))->assertSee('Lampu kamar mati')->assertDontSee('Cat dinding mengelupas');
    }

    public function test_blocking_a_vacant_room_is_released_when_the_ticket_ends(): void
    {
        [, $owner, $occupied, $vacant] = $this->world();
        $this->actingAs($owner);

        $this->post(route('owner.maintenance.store'), $this->ticket(['room_id' => $vacant->id, 'block_room' => 1]));
        $rec = MaintenanceRecord::where('room_id', $vacant->id)->firstOrFail();
        $this->assertSame('maintenance', $vacant->fresh()->status);
        $this->assertTrue($rec->blocked_room);

        $this->post(route('owner.maintenance.transition', [$rec, 'complete']))->assertSessionHas('ok');
        $this->assertSame('available', $vacant->fresh()->status);
        $this->assertSame(2, RoomStatusLog::where('room_id', $vacant->id)->count());

        $this->post(route('owner.maintenance.store'), $this->ticket(['room_id' => $occupied->id, 'block_room' => 1])); // an occupied room is never blocked
        $this->assertSame('occupied', $occupied->fresh()->status);
    }

    public function test_status_flow_and_its_guards(): void
    {
        [, $owner, $occupied] = $this->world();
        $this->actingAs($owner)->post(route('owner.maintenance.store'), $this->ticket(['room_id' => $occupied->id]));
        $rec = MaintenanceRecord::firstOrFail();

        $this->post(route('owner.maintenance.transition', [$rec, 'start']))->assertSessionHas('ok');
        $this->post(route('owner.maintenance.transition', [$rec, 'start']))->assertSessionHas('err');
        $this->post(route('owner.maintenance.transition', [$rec, 'complete']))->assertSessionHas('ok');
        $this->post(route('owner.maintenance.transition', [$rec, 'complete']))->assertSessionHas('err');
        $this->post(route('owner.maintenance.transition', [$rec, 'cancel']))->assertSessionHas('err');
        $this->assertSame('done', $rec->fresh()->status);
        $this->assertNotNull($rec->fresh()->completed_on);
    }

    public function test_the_same_ticket_form_cannot_post_twice(): void
    {
        [, $owner, $occupied] = $this->world();
        $payload = $this->ticket(['room_id' => $occupied->id, 'rid' => 'same-1']);
        $this->actingAs($owner);

        $this->post(route('owner.maintenance.store'), $payload);
        $this->post(route('owner.maintenance.store'), $payload)->assertSessionHas('ok', fn ($m) => str_contains($m, 'sudah tercatat'));
        $this->assertSame(1, MaintenanceRecord::count());
    }

    public function test_cost_books_exactly_one_expense_and_changes_replace_it(): void
    {
        [$p, $owner, $occupied] = $this->world();
        $this->actingAs($owner)->post(route('owner.maintenance.store'), $this->ticket(['room_id' => $occupied->id]));
        $rec = MaintenanceRecord::firstOrFail();
        $nov = fn () => Ledger::statement($p->id, Carbon::parse('2026-11-01', 'Asia/Jakarta'), Carbon::parse('2026-11-30', 'Asia/Jakarta'))['totals']['expense'];

        $this->post(route('owner.maintenance.cost', $rec), ['amount' => 150000, 'method' => 'cash', 'spent_on' => '2026-11-19'])->assertSessionHasNoErrors();
        $e = Expense::whereNull('voided_at')->firstOrFail();
        $this->assertSame(['Perbaikan & pemeliharaan', 150000, $rec->id], [$e->category, (int) $e->amount, $e->maintenance_record_id]);
        $this->assertSame(150000, $nov());

        $this->post(route('owner.maintenance.cost', $rec), ['amount' => 200000, 'method' => 'cash', 'spent_on' => '2026-11-19']);
        $this->assertSame(1, Expense::whereNull('voided_at')->count());
        $this->assertSame(2, Expense::count());            // the old one is kept, cancelled
        $this->assertSame(200000, $nov());                 // never counted twice
        $this->assertSame(200000, (int) $rec->fresh()->cost);

        $this->post(route('owner.maintenance.cost', $rec), ['amount' => 0, 'method' => 'cash', 'spent_on' => '2026-11-19']);
        $this->assertSame(0, Expense::whereNull('voided_at')->count());
        $this->assertSame(0, $nov());
    }

    public function test_buying_stock_books_the_expense_in_the_same_step(): void
    {
        [$p, $owner] = $this->world();
        $item = $this->item($p, 'Lampu LED 12W', 0, 5);
        $this->actingAs($owner);
        $buy = ['qty' => 10, 'total_cost' => 250000, 'method' => 'cash', 'spent_on' => '2026-11-19'];

        $this->post(route('owner.inventory.in', $item), $buy + ['rid' => 'b1', 'as_expense' => 1])->assertSessionHasNoErrors();
        $this->post(route('owner.inventory.in', $item), $buy + ['rid' => 'b1', 'as_expense' => 1]); // double click

        $item->refresh();
        $this->assertSame([10, 25000], [$item->stock, (int) $item->last_cost]);
        $e = Expense::firstOrFail();
        $this->assertSame(['Perlengkapan', 250000], [$e->category, (int) $e->amount]);
        $this->assertSame(1, InventoryMovement::count());

        $this->post(route('owner.inventory.in', $item), $buy + ['rid' => 'b2']); // not booked as expense
        $this->assertSame(20, $item->fresh()->stock);
        $this->assertSame(1, Expense::count());
    }

    public function test_using_items_for_a_ticket_reduces_stock_without_a_second_expense(): void
    {
        [$p, $owner, $occupied] = $this->world();
        $item = $this->item($p, 'Lampu LED 12W', 3, 1);
        $this->actingAs($owner)->post(route('owner.maintenance.store'), $this->ticket(['room_id' => $occupied->id]));
        $rec = MaintenanceRecord::firstOrFail();

        $this->post(route('owner.maintenance.use', $rec), ['item_id' => $item->id, 'qty' => 2, 'rid' => 'u1'])->assertSessionHasNoErrors();
        $this->post(route('owner.maintenance.use', $rec), ['item_id' => $item->id, 'qty' => 5, 'rid' => 'u2'])->assertSessionHasErrors('qty'); // not enough stock

        $m = InventoryMovement::firstOrFail();
        $this->assertSame([1, -2, $rec->id, $occupied->id], [$item->fresh()->stock, $m->delta, $m->maintenance_record_id, $m->room_id]);
        $this->assertSame(0, Expense::count());
        $this->get(route('owner.maintenance.show', $rec))->assertSee('Lampu LED 12W');
    }

    public function test_stock_count_correction_and_status_thresholds(): void
    {
        [$p, $owner] = $this->world();
        $item = $this->item($p, 'Keran air', 9, 5);
        $this->actingAs($owner);

        $this->post(route('owner.inventory.adjust', $item), ['counted' => 7, 'reason' => 'Hitung bulanan', 'rid' => 'a1'])->assertSessionHasNoErrors();
        $m = InventoryMovement::firstOrFail();
        $this->assertSame(['adjust', -2, 7], [$m->type, $m->delta, $m->stock_after]);
        $this->post(route('owner.inventory.adjust', $item), ['counted' => 7, 'reason' => 'lagi', 'rid' => 'a2'])->assertSessionHasErrors('counted');
        $this->post(route('owner.inventory.adjust', $item), ['counted' => 6, 'reason' => '', 'rid' => 'a3'])->assertSessionHasErrors('reason');

        foreach ([[6, 'Aman'], [5, 'Menipis'], [0, 'Habis']] as [$stock, $want]) {
            $item->stock = $stock;
            $this->assertSame($want, $item->status());
        }
        $item->update(['stock' => 4]);
        $this->get(route('owner.inventory'))->assertSee('Menipis');
    }

    public function test_item_names_are_unique_per_property_and_initial_stock_is_recorded(): void
    {
        [$p, $owner] = $this->world();
        $this->actingAs($owner);

        $this->post(route('owner.inventory.store'), ['name' => 'Saklar', 'unit' => 'pcs', 'min_stock' => 4, 'initial' => 6])->assertSessionHasNoErrors();
        $this->post(route('owner.inventory.store'), ['name' => 'Saklar', 'unit' => 'pcs'])->assertSessionHasErrors('name');

        $this->assertSame(6, InventoryItem::firstOrFail()->stock);
        $this->assertSame('Stok awal', InventoryMovement::firstOrFail()->reason);
        $this->assertSame(0, Expense::count());
    }

    public function test_ticket_photos_are_private_and_only_images(): void
    {
        Storage::fake();
        [, $owner, $occupied] = $this->world();
        $this->actingAs($owner);

        $this->post(route('owner.maintenance.store'), $this->ticket(['room_id' => $occupied->id, 'photo' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]))->assertSessionHasErrors('photo');
        $this->post(route('owner.maintenance.store'), $this->ticket(['room_id' => $occupied->id, 'photo' => UploadedFile::fake()->create('lampu.jpg', 100, 'image/jpeg')]))->assertSessionHasNoErrors();

        $rec = MaintenanceRecord::firstOrFail();
        Storage::assertExists($rec->photos[0]);
        $this->get(route('owner.maintenance.photo', [$rec, 0]))->assertOk();
        $this->get(route('owner.maintenance.photo', [$rec, 7]))->assertNotFound();
        auth()->logout();
        $this->get(route('owner.maintenance.photo', [$rec, 0]))->assertRedirect(route('login'));
    }

    public function test_tenant_requests_stay_within_the_tenants_own_rental(): void
    {
        [$p, $owner, $occupied, $vacant, , , $alma] = $this->world();
        [, , $budi] = $this->tenantIn($p, $vacant, 'Budi Santoso', '6281300000202');

        $this->actingAs($alma)->post(route('tenant.maintenance.store'), ['rid' => 't1', 'title' => 'Keran menetes', 'category' => 'Air & kamar mandi', 'description' => 'Menetes terus'])
            ->assertSessionHasNoErrors();
        $this->post(route('tenant.maintenance.store'), ['rid' => 't1', 'title' => 'Keran menetes', 'category' => 'Air & kamar mandi', 'description' => 'Menetes terus']); // double click

        $rec = MaintenanceRecord::firstOrFail();
        $this->assertSame(['tenant', $occupied->id, 'reported'], [$rec->reported_by_type, $rec->room_id, $rec->status]);
        $this->assertSame(1, MaintenanceRecord::count());
        $this->assertNotNull($rec->rental_id);

        $this->get('/penghuni/pemeliharaan')->assertOk()->assertSee('Keran menetes');
        auth()->logout();
        $this->actingAs($budi)->get('/penghuni/pemeliharaan')->assertOk()->assertDontSee('Keran menetes');
        auth()->logout();
        $this->actingAs($owner)->get(route('owner.maintenance'))->assertSee('Keran menetes')->assertSee('oleh penghuni');
    }

    public function test_a_tenant_without_an_active_rental_cannot_file_requests(): void
    {
        [$p, , $occupied, , , $rental, $alma] = $this->world();
        $rental->update(['status' => 'ended']);

        $this->actingAs($alma)->post(route('tenant.maintenance.store'), ['title' => 'x', 'category' => 'Lampu', 'description' => 'y'])->assertSessionHasErrors('title');
        $this->assertSame(0, MaintenanceRecord::count());
    }

    public function test_isolation_and_roles(): void
    {
        [, $owner, , , , , $alma] = $this->world();
        $b = Property::create(['name' => 'Kos B', 'slug' => 'b']);
        $f = Floor::create(['property_id' => $b->id, 'name' => 'L1']);
        $t = RoomType::create(['property_id' => $b->id, 'name' => 'B', 'capacity' => 1, 'rate_one' => 1]);
        $room = Room::create(['property_id' => $b->id, 'floor_id' => $f->id, 'room_type_id' => $t->id, 'code' => '901', 'status' => 'available']);
        $other = MaintenanceRecord::create(['property_id' => $b->id, 'room_id' => $room->id, 'title' => 'Rahasia B', 'category' => 'Lainnya', 'reported_on' => '2026-11-01']);
        $otherItem = InventoryItem::create(['property_id' => $b->id, 'name' => 'Barang B', 'unit' => 'pcs']);

        $this->actingAs($owner);
        $this->get(route('owner.maintenance.show', $other))->assertNotFound();
        $this->post(route('owner.maintenance.transition', [$other, 'start']))->assertNotFound();
        $this->get(route('owner.inventory.show', $otherItem))->assertNotFound();
        $this->get(route('owner.maintenance'))->assertDontSee('Rahasia B');

        auth()->logout();
        $this->actingAs($alma);
        foreach (['owner.maintenance', 'owner.inventory'] as $route) $this->get(route($route))->assertForbidden();
    }

    public function test_dashboard_counts_open_tickets_and_low_stock(): void
    {
        [$p, $owner, $occupied] = $this->world();
        $this->item($p, 'Keran air', 2, 3);
        $this->actingAs($owner)->post(route('owner.maintenance.store'), $this->ticket(['room_id' => $occupied->id]));

        $this->get(route('owner.dashboard'))->assertOk()->assertSee('Perbaikan terbuka')->assertSee('Stok menipis');
    }
}
