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
        $this->get(route('owner.inventory'))->assertSee('Stok habis')->assertDontSee('Menipis');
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

        $this->get(route('owner.dashboard'))->assertOk()->assertSee('Perbaikan terbuka')->assertSee('Stok habis');
    }

    public function test_stock_popup_records_dates_cash_and_deletes_catalog_without_deleting_history(): void
    {
        [$p, $owner, $room] = $this->world();
        $this->actingAs($owner)->post(route('owner.inventory.store'), [
            'name' => 'Lampu ECOLINK 7 Watt', 'initial' => 3, 'unit_cost' => 45000,
            'source' => 'existing', 'spent_on' => '2026-10-30',
        ])->assertSessionHasNoErrors();
        $item = InventoryItem::sole();
        $this->assertSame(45000, (int) $item->last_cost);
        $this->assertDatabaseCount('expenses', 0);
        $this->assertSame('2026-10-30', InventoryMovement::sole()->moved_on->toDateString());
        $buy = ['qty' => 2, 'unit_cost' => 45000, 'as_expense' => 1, 'method' => 'transfer', 'spent_on' => '2026-11-05', 'rid' => 'buy8'];
        $this->post(route('owner.inventory.in', $item), $buy)->assertSessionHasNoErrors();
        $this->post(route('owner.inventory.in', $item), $buy)->assertSessionHasNoErrors();
        $this->assertSame(90000, (int) Expense::sole()->amount);
        $this->post(route('owner.inventory.out', $item), ['qty' => 1, 'reason' => 'Dipakai untuk perbaikan', 'room_id' => $room->id, 'moved_on' => '2026-11-09', 'rid' => 'out8'])->assertSessionHasNoErrors();
        $this->assertSame(4, $item->fresh()->stock);
        $this->assertDatabaseCount('expenses', 1);
        $this->post(route('owner.inventory.out', $item), ['qty' => 10, 'reason' => 'Habis terpakai'])->assertSessionHasErrors('qty');
        $this->get(route('owner.inventory'))->assertOk()->assertSee('Riwayat Lampu ECOLINK 7 Watt')->assertSee('9 Nov 2026')->assertSee('Rp 90.000');
        $this->get(route('owner.reports', ['bulan' => '2026-11']))->assertOk()->assertSee('Lampu ECOLINK 7 Watt')->assertSee('9 Nov 2026')->assertDontSee('30 Okt 2026');
        $excel = $this->get(route('owner.reports.excel', ['bulan' => '2026-11']))->assertOk();
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($excel->baseResponse->getFile()->getPathname()) === true);
        $this->assertStringContainsString('Cashflow', $zip->getFromName('xl/workbook.xml'));
        $this->assertFalse($zip->getFromName('xl/worksheets/sheet2.xml'));
        $this->assertStringContainsString('Logistik / perlengkapan', $zip->getFromName('xl/worksheets/sheet1.xml'));
        $this->assertStringContainsString('<c r="B7" s="3"><v>-90000</v></c>', $zip->getFromName('xl/worksheets/sheet1.xml'));
        $this->assertStringNotContainsString('Lampu ECOLINK 7 Watt', $zip->getFromName('xl/worksheets/sheet1.xml'));
        $zip->close();
        $reference = $item->id;
        $this->delete(route('owner.inventory.destroy', $item))->assertSessionHas('ok');
        $this->assertNull($item->fresh());
        $this->assertDatabaseCount('inventory_movements', 4);
        $this->assertDatabaseHas('inventory_movements', ['item_ref' => $reference, 'inventory_item_id' => null, 'item_name' => 'Lampu ECOLINK 7 Watt', 'delta' => -4, 'stock_after' => 0]);
        $this->assertDatabaseCount('expenses', 1);
        $this->assertNotNull(Expense::sole()->inventory_movement_id);
        $this->get(route('owner.inventory', ['bulan' => '2026-11']))->assertOk()->assertDontSee('Barang dihapus dari persediaan')->assertSee('Rp 90.000')->assertSee('Tidak ada barang.')->assertDontSee('Riwayat masuk &amp; keluar', false);
        $this->get(route('owner.inventory.show', $item))->assertNotFound();
        $this->get(route('owner.reports', ['bulan' => '2026-11']))->assertOk()->assertSee('Lampu ECOLINK 7 Watt');
        $this->get(route('owner.reports.excel', ['bulan' => '2026-11']))->assertOk();
        $this->post(route('owner.inventory.store'), ['name' => 'Lampu ECOLINK 7 Watt', 'initial' => 1])->assertSessionHasNoErrors();
        $new = InventoryItem::sole();
        $this->assertNotSame($reference, $new->id);
        $this->assertSame(2, \App\Support\Finance\InventoryReport::summary(InventoryMovement::with('item')->get())->count());
    }

    public function test_deleted_used_item_preserves_maintenance_and_deposit_cost_and_no_second_expense(): void
    {
        [$p, $owner, $room, , $tenant, $rental] = $this->world();
        $item = $this->item($p, 'Lampu', 3);
        $item->update(['last_cost' => 45000]);
        $this->actingAs($owner)->post(route('owner.maintenance.store'), $this->ticket(['room_id' => $room->id]));
        $record = MaintenanceRecord::sole();
        $this->post(route('owner.maintenance.transition', [$record, 'start']), ['item_id' => $item->id, 'qty' => 1, 'charge_deposit' => 1, 'rid' => 'delete-uses'])->assertSessionHas('ok');
        $this->assertSame(45000, \App\Support\Finance\MaintenanceDeposit::pending($rental->id)->sum('amount'));
        $this->delete(route('owner.inventory.destroy', $item))->assertSessionHas('ok');
        $this->assertDatabaseCount('expenses', 0);
        $this->assertSame(45000, \App\Support\Finance\MaintenanceDeposit::pending($rental->id)->sum('amount'));
        $this->get(route('owner.maintenance.show', $record))->assertOk()->assertSee('Lampu')->assertSee('Rp 45.000');
        $this->assertDatabaseHas('inventory_movements', ['maintenance_record_id' => $record->id, 'inventory_item_id' => null, 'delta' => -1]);
    }

    public function test_legacy_archived_item_can_be_restored_or_deleted_and_other_property_is_protected(): void
    {
        [$p, $owner] = $this->world();
        $archived = $this->item($p, 'Arsip lama');
        $archived->update(['is_active' => false]);
        $other = Property::create(['name' => 'Kos B', 'slug' => 'b']);
        $otherItem = $this->item($other, 'Rahasia');
        $this->actingAs($owner)->get(route('owner.inventory', ['arsip' => 1]))->assertOk()->assertSee('Aktifkan kembali')->assertSee('Hapus barang');
        $this->post(route('owner.inventory.restore', $archived))->assertSessionHas('ok');
        $this->assertTrue($archived->fresh()->is_active);
        $archived->update(['is_active' => false]);
        $this->delete(route('owner.inventory.destroy', $archived))->assertSessionHas('ok');
        $this->assertNull($archived->fresh());
        $this->delete(route('owner.inventory.destroy', $otherItem))->assertNotFound();
        $this->assertDatabaseHas('inventory_items', ['id' => $otherItem->id]);
    }

    public function test_inventory_monthly_cash_uses_actual_nonvoided_expenses_not_usage_value(): void
    {
        [$p, $owner] = $this->world();
        $item = $this->item($p, 'Kran', 0);
        $this->actingAs($owner);
        $buy = ['qty' => 2, 'unit_cost' => 50000, 'as_expense' => 1, 'method' => 'cash'];
        $this->post(route('owner.inventory.in', $item), $buy + ['spent_on' => '2026-10-31'])->assertSessionHasNoErrors();
        $this->post(route('owner.inventory.in', $item), $buy + ['spent_on' => '2026-11-01'])->assertSessionHasNoErrors();
        $this->post(route('owner.inventory.in', $item), ['qty' => 1, 'unit_cost' => 99000, 'as_expense' => 1, 'method' => 'cash', 'spent_on' => '2026-11-02'])->assertSessionHasNoErrors();
        Expense::where('amount', 99000)->update(['voided_at' => now()]);
        $this->post(route('owner.inventory.out', $item), ['qty' => 1, 'reason' => 'Habis terpakai', 'moved_on' => '2026-11-03'])->assertSessionHasNoErrors();
        $this->get(route('owner.inventory', ['bulan' => '2026-11']))->assertOk()
            ->assertViewHas('spent', 100000)->assertViewHas('items', fn ($items) => $items->first()->movements->count() === 4)
            ->assertDontSee('id="riwayat-barang"', false);
        $this->get(route('owner.inventory', ['bulan' => '2026-10']))->assertOk()->assertViewHas('spent', 100000);
    }

    public function test_inventory_history_is_grouped_only_under_its_item(): void
    {
        [$p, $owner] = $this->world();
        $a = $this->item($p, 'Lampu A', 0);
        $b = $this->item($p, 'Kran B', 0);
        $this->actingAs($owner);
        $this->post(route('owner.inventory.in', $a), ['qty' => 3, 'unit_cost' => 45000, 'as_expense' => 1, 'method' => 'cash', 'spent_on' => '2026-11-01'])->assertSessionHasNoErrors();
        $this->post(route('owner.inventory.in', $b), ['qty' => 2, 'unit_cost' => 50000, 'as_expense' => 1, 'method' => 'cash', 'spent_on' => '2026-11-02'])->assertSessionHasNoErrors();
        $this->get(route('owner.inventory'))->assertOk()
            ->assertSee('aria-controls="history-'.$a->id.'"', false)
            ->assertSee('aria-controls="history-'.$b->id.'"', false)
            ->assertDontSee('id="riwayat-barang"', false)
            ->assertViewHas('items', fn ($items) => $items->every(fn ($item) => $item->movements->count() === 1
                && $item->movements->first()->inventory_item_id === $item->id));
        $this->get(route('owner.inventory.show', $a))->assertOk()->assertSee('Rp 135.000')->assertDontSee('Rp 100.000');
    }

    public function test_new_purchase_and_approval_choice_are_atomic_and_checkout_deducts_snapshot_only_once(): void
    {
        [$p, $owner, $room, , $tenant, $rental] = $this->world();
        $this->actingAs($owner)->post(route('owner.inventory.store'), [
            'name' => 'Lampu 7 Watt', 'initial' => 4, 'unit_cost' => 45000,
            'source' => 'purchase', 'method' => 'cash', 'spent_on' => '2026-11-02',
        ])->assertSessionHasNoErrors();
        $item = InventoryItem::sole();
        $this->assertSame(180000, (int) Expense::sole()->amount);
        $this->post(route('owner.maintenance.store'), $this->ticket(['room_id' => $room->id]));
        $first = MaintenanceRecord::sole();
        $start = ['source' => 'stock', 'item_id' => $item->id, 'qty' => 1, 'charge_deposit' => 1, 'rid' => 'repair8'];
        $this->post(route('owner.maintenance.transition', [$first, 'start']), $start)->assertSessionHas('ok');
        $this->post(route('owner.maintenance.transition', [$first, 'start']), $start)->assertSessionHas('err');
        $this->assertSame(3, $item->fresh()->stock);
        $this->assertSame(45000, \App\Support\Finance\MaintenanceDeposit::pending($rental->id)->sum('amount'));
        $this->assertSame('active', $rental->fresh()->status);
        $this->post(route('owner.maintenance.store'), $this->ticket(['room_id' => $room->id, 'title' => 'Lampu lain']));
        $second = MaintenanceRecord::latest('id')->first();
        $this->post(route('owner.maintenance.transition', [$second, 'start']), array_merge($start, ['charge_deposit' => 0, 'rid' => 'repair9']))->assertSessionHas('ok');
        $this->assertSame(2, $item->fresh()->stock);
        $this->assertDatabaseCount('expenses', 1);
        // Later restock at different price must not change the original deduction.
        $this->post(route('owner.inventory.in', $item), ['qty' => 1, 'unit_cost' => 60000, 'method' => 'cash', 'as_expense' => 1, 'spent_on' => '2026-11-20'])->assertSessionHasNoErrors();
        $this->get(route('owner.tenants.show', $tenant))->assertSee('Rp 455.000');
        $this->post(route('owner.checkout.start', $tenant))->assertRedirect();
        $checkout = \App\Models\Checkout::sole();
        $this->assertSame(45000, $checkout->calc()['deducted']);
        $this->get(route('owner.checkout.show', $checkout))->assertOk()->assertSee('Potongan otomatis dari tiket pemeliharaan')->assertSee('Rp 455.000');
        $this->post(route('owner.checkout.finalize', $checkout), ['end_date' => '2026-11-20', 'settled_on' => '2026-11-20', 'room_status' => 'available', 'method' => 'transfer'])->assertSessionHas('ok');
        $settlement = \App\Models\DepositSettlement::sole();
        $this->assertSame(45000, (int) $settlement->deducted);
        $this->assertSame(455000, (int) $settlement->refund);
        $this->assertDatabaseCount('checkout_damages', 1);
        $this->assertDatabaseCount('expenses', 2);
        $this->post(route('owner.maintenance.cost', $first), ['amount' => 10000, 'method' => 'cash', 'spent_on' => '2026-11-20'])->assertSessionHasErrors('amount');
    }

    public function test_cancelled_deposit_ticket_no_longer_reduces_refund_and_insufficient_stock_rolls_back(): void
    {
        [$p, $owner, $room, , $tenant, $rental] = $this->world();
        $item = $this->item($p, 'Lampu', 1);
        $item->update(['last_cost' => 45000]);
        $this->actingAs($owner)->post(route('owner.maintenance.store'), $this->ticket(['room_id' => $room->id]));
        $record = MaintenanceRecord::sole();
        $this->post(route('owner.maintenance.transition', [$record, 'start']), ['source' => 'stock', 'item_id' => $item->id, 'qty' => 2, 'charge_deposit' => 1])->assertSessionHasErrors('qty');
        $this->assertNull($record->fresh()->charge_deposit);
        $this->assertSame('reported', $record->fresh()->status);
        $this->assertDatabaseCount('inventory_movements', 0);
        $this->post(route('owner.maintenance.transition', [$record, 'start']), ['source' => 'stock', 'item_id' => $item->id, 'qty' => 1, 'charge_deposit' => 1])->assertSessionHas('ok');
        $this->post(route('owner.maintenance.transition', [$record, 'cancel']))->assertSessionHas('ok');
        $this->assertTrue(\App\Support\Finance\MaintenanceDeposit::pending($rental->id)->isEmpty());
        $this->assertSame(0, $item->fresh()->stock);
        $this->assertDatabaseCount('inventory_movements', 1);
    }
}
