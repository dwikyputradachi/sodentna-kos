<?php

namespace Tests\Feature;

use App\Actions\EndRental;
use App\Actions\GenerateInvoices;
use App\Models\Floor;
use App\Models\Invoice;
use App\Models\Property;
use App\Models\Rental;
use App\Models\RentalApplication;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Tenant;
use App\Models\TransferProof;
use App\Models\User;
use App\Models\WaitingListEntry;
use App\Support\Settings;
use App\Support\Whatsapp\AutoMessenger;
use App\Support\Whatsapp\BotSender;
use App\Support\Whatsapp\OwnerDigest;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TransferProofTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $resident;

    private Room $room;

    private Rental $lease;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-21 10:00:00', 'Asia/Jakarta'));
        $property = Property::create(['slug' => 'contoh', 'name' => 'Contoh']);
        $user = User::create(['role' => 'owner', 'name' => 'Pengelola', 'phone' => '6281211110000', 'password' => 'example-test']);
        $user->properties()->attach($property->id);
        $this->owner = $user;
        $this->actingAs($user);
        Storage::fake('local');
        Http::preventStrayRequests();
        config(['sodentna.property_id' => $property->id, 'sodentna.bank' => 'Bank uji', 'sodentna.account' => '000000000', 'sodentna.holder' => 'Pemilik uji',
            'sodentna.owner_alerts' => true, 'sodentna.interval' => 10, 'sodentna.owner_phone' => '081222220000',
            'whatsapp.bot.url' => 'https://bot.test/send', 'whatsapp.bot.key' => 'dummy', 'whatsapp.gap_seconds' => [0, 0]]);
        $this->resident = User::create(['role' => 'tenant', 'name' => 'Ayu', 'phone' => '6281200001111', 'password' => 'example-test']);
        $floor = Floor::create(['name' => 'Lantai 1']);
        $type = RoomType::create(['name' => 'Standar', 'capacity' => 2, 'rate_one' => 1500000, 'rate_two' => 2000000, 'deposit_amount' => 500000]);
        $this->room = Room::create(['floor_id' => $floor->id, 'room_type_id' => $type->id, 'code' => '02', 'status' => 'occupied']);
        $user->forceFill(['password_changed_at' => now()])->save();
        $this->resident->forceFill(['password_changed_at' => now()])->save();
        $tenant = Tenant::create(['user_id' => $this->resident->id, 'name' => "A'yu", 'phone' => '6281200001111', 'id_number' => '1234567', 'status' => 'active']);
        $this->lease = Rental::create(['tenant_id' => $tenant->id, 'room_id' => $this->room->id, 'mode' => 'monthly', 'occupants' => 2, 'start_date' => '2026-11-01', 'rate' => 2000000, 'deposit_amount' => 500000, 'billing_anchor_day' => 1, 'next_due_date' => '2027-01-01', 'status' => 'active']);
    }

    private function makeBill(string $day): Invoice
    {
        return Invoice::create(['rental_id' => $this->lease->id, 'kind' => 'monthly', 'number' => 'INV-'.$day, 'period_start' => $day, 'period_end' => Carbon::parse($day)->addDays(29), 'due_date' => $day, 'rent_amount' => 2000000, 'deposit_amount' => 0, 'total_amount' => 2000000, 'status' => 'unpaid']);
    }

    private function submit(Invoice $bill)
    {
        $file = UploadedFile::fake()->createWithContent('bukti.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));

        return $this->actingAs($this->resident)->post(route('tenant.transfer.store', $bill), ['proof' => $file, 'status' => 'paid', 'amount' => 1]);
    }

    private function approve(TransferProof $proof)
    {
        return $this->actingAs($this->owner)->post(route('owner.transfer.review', $proof), ['decision' => 'approve', 'checked' => '1', 'paid_on' => '2026-12-21']);
    }

    public function test_transfer_needs_owner_review_and_only_makes_one_receipt(): void
    {
        Http::fake();
        $bill = $this->makeBill('2026-12-24');
        $this->actingAs($this->resident)->get(route('tenant.bills'))->assertOk()->assertSee('Bank uji')->assertSee('Kirim konfirmasi ke Pengelola')->assertDontSee('Kirim Bukti Transfer via WhatsApp')->assertDontSee('Konfirmasi Bayar Tunai via WhatsApp');
        $this->submit($bill)->assertSessionHas('proof_ok');
        $this->submit($bill)->assertSessionHasErrors('proof');
        $this->assertSame('unpaid', $bill->fresh()->status);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('receipts', 0);
        $proof = TransferProof::sole();
        Storage::disk('local')->assertExists($proof->path);
        $this->assertCount(1, Storage::disk('local')->allFiles());
        $this->get(route('tenant.bills'))->assertSee('Menunggu Verifikasi')->assertDontSee('Bayar Tagihan');
        $this->get(route('transfer.show', $proof))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->actingAs($this->owner)->get(route('owner.billing', ['tab' => 'verifikasi']))->assertOk()->assertSee('Periksa transfer')->assertSee('Perbesar bukti')->assertDontSee('Kirim Pengingat');
        $this->get(route('owner.dashboard'))->assertSee('bukti transfer menunggu pemeriksaan');
        $this->post(route('owner.billing.pay', $bill), ['method' => 'cash', 'paid_on' => '2026-12-21'])->assertSessionHasErrors();
        $this->post(route('owner.billing.void', $bill), ['reason' => 'Test'])->assertSessionHas('err');
        $this->post(route('owner.transfer.review', $proof), ['decision' => 'approve', 'paid_on' => '2026-12-21'])->assertSessionHasErrors('checked');
        $this->post(route('owner.transfer.review', $proof), [
            'decision' => 'approve', 'checked' => '1', 'paid_on' => '2026-12-21',
            'receipt_note' => 'Panjar bulan berikutnya',
        ])->assertSessionHas('ok');
        $this->assertDatabaseHas('receipts', ['note' => 'Panjar bulan berikutnya']);
        $this->approve($proof)->assertSessionHas('err');
        $this->assertSame('paid', $bill->fresh()->status);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('receipts', 1);
        $this->assertDatabaseHas('payments', ['id' => $proof->fresh()->payment_id, 'method' => 'transfer', 'amount' => 2000000]);
        $this->get(route('owner.billing', ['tab' => 'lunas']))->assertOk()->assertSee('Lihat bukti transfer')->assertSee('Kuitansi');
        $this->actingAs($this->resident)->get(route('tenant.history'))->assertOk()->assertSee('Lihat bukti transfer')->assertSee('Lihat Kuitansi');
        $this->get(route('tenant.bills'))->assertOk()->assertSee('Lihat bukti transfer')->assertSee('Lunas');
        Http::assertNothingSent();
    }

    public function test_other_users_cannot_view_upload_or_accept_proof(): void
    {
        $bill = $this->makeBill('2026-12-21');
        $this->submit($bill);
        $proof = TransferProof::sole();
        $this->post(route('owner.transfer.review', $proof))->assertForbidden();
        $other = User::create(['name' => 'Budi', 'role' => 'tenant', 'phone' => '6281222228888', 'password' => 'example-test']);
        $other->forceFill(['password_changed_at' => now()])->save();
        Tenant::create(['user_id' => $other->id, 'status' => 'active', 'phone' => $other->phone, 'name' => 'Budi']);
        $this->actingAs($other)->get(route('transfer.show', $proof))->assertNotFound();
        $this->post(route('tenant.transfer.store', $bill))->assertNotFound();
        $this->get(route('tenant.bills'))->assertDontSee($bill->number);
        $outside = User::create(['name' => 'Lain', 'role' => 'owner', 'phone' => '6281222228877', 'password' => 'example-test']);
        $outside->forceFill(['password_changed_at' => now()])->save();
        $this->actingAs($outside)->get(route('transfer.show', $proof))->assertNotFound();
        $this->post(route('owner.transfer.review', $proof))->assertNotFound();
    }

    public function test_rejected_proof_can_be_replaced_without_accepting_the_old_one(): void
    {
        $bill = $this->makeBill('2026-12-21');
        $this->submit($bill);
        $proof = TransferProof::sole();
        $this->actingAs($this->owner)->post(route('owner.transfer.review', $proof), ['decision' => 'reject'])->assertSessionHasErrors('reason');
        $this->post(route('owner.transfer.review', $proof), ['decision' => 'reject', 'reason' => 'Nominal tidak terlihat'])->assertSessionHas('ok');
        $this->actingAs($this->resident)->get(route('tenant.bills'))->assertSee('Nominal tidak terlihat');
        $this->submit($bill)->assertSessionHas('proof_ok');
        $this->approve($proof)->assertSessionHas('err');
        $this->assertDatabaseCount('payments', 0);
        $this->approve(TransferProof::where('status', 'pending')->sole())->assertSessionHas('ok');
        $this->assertDatabaseCount('receipts', 1);
    }

    public function test_invalid_files_missing_bank_and_paid_invoice_are_blocked(): void
    {
        $bill = $this->makeBill('2026-12-21');
        $this->actingAs($this->resident)->post(route('tenant.transfer.store', $bill), ['proof' => UploadedFile::fake()->createWithContent('bad.png', 'invalid')])->assertSessionHasErrors('proof');
        $bill->update(['status' => 'paid']);
        $this->submit($bill)->assertSessionHasErrors('proof');
        config(['sodentna.account' => null]);
        $this->submit($bill)->assertForbidden();
        $this->assertDatabaseCount('transfer_proofs', 0);
        $this->assertCount(0, Storage::disk('local')->allFiles());
    }

    public function test_no_invoice_at_h4_and_first_reminder_at_h3_only_once(): void
    {
        Http::fake();
        $this->lease->update(['next_due_date' => '2026-12-25', 'billing_anchor_day' => 25]);
        Settings::set($this->lease->property_id, 'wa_auto', true);
        $this->assertSame(0, app(GenerateInvoices::class)->run());
        $this->travel(1)->day();
        $this->assertSame(1, app(GenerateInvoices::class)->run());
        $this->assertSame(0, app(GenerateInvoices::class)->run());
        $bot = app(AutoMessenger::class);
        $this->assertSame(1, $bot->run()['sent']);
        $this->assertSame(0, $bot->run()['sent']);
        $this->submit(Invoice::sole());
        $this->travel(3)->days();
        $this->assertSame(0, $bot->run()['sent']);
        Http::assertSentCount(1);
    }

    public function test_owner_digest_groups_new_items_and_observes_cooldown(): void
    {
        Http::fake();
        $digest = app(OwnerDigest::class);
        $bot = app(BotSender::class);
        $this->assertNull($digest->run($bot));
        $this->assertDatabaseCount('owner_alerts', 0);
        RentalApplication::create([
            'code' => 'TEST-1', 'room_type_id' => $this->room->room_type_id, 'room_id' => $this->room->id, 'mode' => 'monthly', 'occupants' => 1,
            'start_date' => '2030-01-31', 'payment_method' => 'transfer', 'name' => 'Budi', 'phone' => '62811110000', 'birth_place' => 'Batam', 'birth_date' => '2000-01-01',
            'address' => 'Uji', 'id_number' => '0000000000000000', 'job' => 'Karyawan', 'institution' => 'Uji', 'emergency_name' => 'Ibu', 'emergency_relation' => 'Ibu',
            'emergency_phone' => '6281200000099', 'emergency_address' => 'Uji', 'id_doc_path' => 'identitas/x.jpg', 'consented_at' => now(), 'status' => 'pending',
        ]);
        $this->submit($this->makeBill('2026-12-21'));
        $this->assertTrue($digest->run($bot));
        Http::assertSent(fn ($r) => str_contains($r['pesan'], '1 bukti transfer') && str_contains($r['pesan'], '1 pengajuan sewa') && ! str_contains($r['pesan'], 'Budi') && $r['nomor'] === '6281222220000');
        $this->submit($this->makeBill('2027-01-21'));
        $this->travel(9)->minutes();
        $this->assertNull($digest->run($bot));
        $this->travel(1)->minute();
        $this->assertTrue($digest->run($bot));
        $this->assertNull($digest->run($bot));
        Http::assertSentCount(2);
    }

    public function test_waitlist_digest_prioritizes_oldest_and_repeats_only_unresolved_after_two_days(): void
    {
        Http::fake();
        $a = WaitingListEntry::create(['code'=>'DT-1','name'=>'Pertama','phone'=>'62811110000','desired_start'=>'2027-01-01','status'=>'waiting']);
        $b = WaitingListEntry::create(['code'=>'DT-2','name'=>'Kedua','phone'=>'62811110001','desired_start'=>'2027-01-01','status'=>'offered']);
        $digest = app(OwnerDigest::class);
        $bot = app(BotSender::class);
        $this->assertTrue($digest->run($bot));
        Http::assertSent(fn ($r) => str_contains($r['pesan'], '1. Pertama') && str_contains($r['pesan'], '2. Kedua'));
        $this->travel(1)->days();
        $this->assertNull($digest->run($bot));
        $a->update(['status'=>'converted']);
        $this->travel(1)->days();
        $this->assertTrue($digest->run($bot));
        Http::assertSent(fn ($r) => str_contains($r['pesan'], '1. Kedua') && ! str_contains($r['pesan'], 'Pertama'));
        $b->update(['status'=>'cancelled']);
        $this->travel(2)->days();
        $this->assertNull($digest->run($bot));
        Http::assertSentCount(2);
    }

    public function test_waitlist_digest_length_is_bounded_and_failure_does_not_loop(): void
    {
        Http::fake(['*' => Http::response('limit', 429)]);
        for ($i = 1; $i <= 25; $i++) {
            WaitingListEntry::create(['code'=>'DT-'.$i,'name'=>str_repeat('Nama ', 15).$i,'phone'=>'62811110000','desired_start'=>'2027-01-01','status'=>'waiting']);
        }
        $digest = app(OwnerDigest::class);
        $this->assertFalse($digest->run(app(BotSender::class)));
        Http::assertSent(fn ($r) => mb_strlen($r['pesan']) <= 300 && str_contains($r['pesan'], 'lainnya'));
        $this->travel(2)->hours();
        $this->assertNull($digest->run(app(BotSender::class)));
        Http::assertSentCount(1);
    }

    public function test_owner_digest_waits_for_global_guard_without_losing_alerts(): void
    {
        Http::fake();
        $this->submit($this->makeBill('2026-12-21'));
        $bot = app(BotSender::class);
        $this->assertTrue($bot->send('6281300000101', 'uji')->ok);
        $this->assertNull(app(OwnerDigest::class)->run($bot));
        $this->assertDatabaseHas('owner_alerts', ['status' => 'queued']);
        $this->assertDatabaseCount('message_logs', 0);
        $this->travel(1)->minute();
        $this->assertTrue(app(OwnerDigest::class)->run($bot));
        $this->assertDatabaseHas('owner_alerts', ['status' => 'sent']);
        Http::assertSentCount(2);
    }

    public function test_night_and_processed_proofs_do_not_trigger_notices(): void
    {
        Http::fake();
        $this->travel(11)->hours();
        $this->submit($this->makeBill('2026-12-21'));
        $digest = app(OwnerDigest::class);
        $this->assertNull($digest->run(app(BotSender::class)));
        $this->approve(TransferProof::sole());
        $this->travel(12)->hours();
        $this->assertNull($digest->run(app(BotSender::class)));
        Http::assertNothingSent();
    }

    public function test_limit_response_pauses_other_sends_and_does_not_requeue(): void
    {
        Http::fake(['*' => Http::response('limit', 429)]);
        $this->submit($this->makeBill('2026-12-21'));
        $this->assertFalse(app(OwnerDigest::class)->run(app(BotSender::class)));
        $this->assertTrue(BotSender::paused());
        $this->travel(61)->minutes();
        $this->assertNull(app(OwnerDigest::class)->run(app(BotSender::class)));
        Http::assertSentCount(1);
    }

    public function test_overlapping_reminder_and_timeout_do_not_repeat_the_same_send(): void
    {
        $this->makeBill('2026-12-21');
        Settings::set($this->lease->property_id, 'wa_auto', true);
        $bot = app(AutoMessenger::class);
        $calls = 0;
        Http::fake(function () use (&$calls, $bot) {
            $calls++;
            if ($calls === 1) {
                $bot->run();
            }
            throw new ConnectionException('Timeout');
        });
        $this->assertSame(1, $bot->run()['failed']);
        $this->travel(2)->hours();
        $bot->run();
        $this->assertSame(1, $calls);
        $this->assertDatabaseHas('message_logs', ['kind' => 'due', 'status' => 'uncertain']);
    }

    public function test_review_blocks_checkout_until_handled_and_cash_does_not_inherit_proof(): void
    {
        $bill = $this->makeBill('2026-12-21');
        $this->submit($bill);
        $this->actingAs($this->owner);
        try {
            app(EndRental::class)->handle($this->lease, '2026-12-21', 'available', null, $this->owner);
            $this->fail('Checkout harus menunggu pemeriksaan transfer.');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('bukti transfer', $e->getMessage());
        }
        $this->assertSame('active', $this->lease->fresh()->status);
        $this->post(route('owner.transfer.review', TransferProof::sole()), ['decision' => 'reject', 'reason' => 'Penghuni membayar tunai'])->assertSessionHas('ok');
        $this->post(route('owner.billing.pay', $bill), ['method' => 'cash', 'paid_on' => '2026-12-21'])->assertSessionHas('ok');
        $this->assertNull($bill->fresh()->payment->proof);
        $this->get(route('owner.billing', ['tab' => 'lunas']))->assertSee('Tunai')->assertDontSee('Lihat bukti transfer');
    }

    public function test_cancelled_transfer_cannot_attach_old_proof_to_a_new_payment(): void
    {
        $bill = $this->makeBill('2026-12-21');
        $this->submit($bill);
        $this->approve(TransferProof::sole());
        $old = $bill->fresh()->payment;
        $this->post(route('owner.payments.void', $old), ['reason' => 'Salah pencatatan'])->assertSessionHas('ok');
        $this->submit($bill)->assertSessionHas('proof_ok');
        $this->approve(TransferProof::where('status','pending')->sole());
        $this->assertNotSame($old->proof->id, $bill->fresh()->payment->proof->id);
        $this->assertDatabaseCount('transfer_proofs',2);
    }

    public function test_owner_can_set_bank_without_env_and_resident_sees_new_destination(): void
    {
        config(['sodentna.property_id' => 0, 'sodentna.account' => null]);
        $bill = $this->makeBill('2026-12-21');
        $this->actingAs($this->resident)->get(route('tenant.bills'))->assertOk()->assertSee('Rekening belum tersedia');
        $this->actingAs($this->owner)->get(route('owner.payment-settings'))->assertOk()->assertSee('Rekening pembayaran penghuni')->assertSee('Belum diatur');
        $data = ['bank' => 'Bank baru', 'account' => '00123456789', 'holder' => 'Pemilik Uji', 'current_password' => 'example-test'];
        $this->put(route('owner.payment-settings.bank'), array_replace($data, ['current_password' => 'salah']))->assertSessionHasErrors('current_password');
        $this->assertDatabaseCount('payment_accounts', 0);
        $this->put(route('owner.payment-settings.bank'), array_replace($data, ['account' => 'abc123']))->assertSessionHasErrors('account');
        $this->put(route('owner.payment-settings.bank'), $data)->assertSessionHas('ok');
        $this->assertDatabaseHas('payment_accounts', ['account' => '00123456789', 'changed_by' => $this->owner->id]);
        $this->put(route('owner.payment-settings.bank'), $data)->assertSessionHas('ok');
        $this->assertDatabaseCount('payment_accounts', 1);
        $this->actingAs($this->resident)->get(route('tenant.bills'))->assertOk()->assertSee('00123456789')->assertSee('Bank baru');
        $this->submit($bill)->assertSessionHas('proof_ok');
        $this->get(route('owner.payment-settings'))->assertForbidden();
        $this->put(route('owner.payment-settings.bank'), $data)->assertForbidden();
        $admin = User::create(['name' => 'Admin', 'role' => 'admin', 'phone' => '6281200004444', 'password' => 'example-test']);
        $admin->properties()->attach($this->lease->property_id);
        $admin->forceFill(['password_changed_at' => now()])->save();
        $this->actingAs($admin)->put(route('owner.payment-settings.bank'), $data)->assertForbidden();
    }

    public function test_replacing_bank_preserves_legacy_account_and_pending_proof(): void
    {
        Http::fake();
        $bill = $this->makeBill('2026-12-21');
        $this->submit($bill)->assertSessionHas('proof_ok');
        $proof = TransferProof::sole();
        $this->actingAs($this->owner)->put(route('owner.payment-settings.bank'), [
            'bank' => 'Bank baru', 'account' => '0123456789', 'holder' => 'Pemilik baru', 'current_password' => 'example-test',
        ])->assertSessionHas('ok');
        $this->assertDatabaseCount('payment_accounts', 2);
        $this->assertDatabaseHas('payment_accounts', ['account' => '000000000', 'changed_by' => null]);
        $this->get(route('owner.payment-settings'))->assertOk()->assertSee('000000000')->assertSee('0123456789')->assertSee('Rekening sebelumnya');
        $this->assertSame('0123456789', \App\Models\PaymentAccount::current($this->lease->property_id)->account);
        $other = Property::create(['name' => 'Kos lain', 'slug' => 'lain']);
        $this->assertNull(\App\Models\PaymentAccount::current($other->id));
        $this->approve($proof)->assertSessionHas('ok');
        $this->assertDatabaseCount('receipts', 1);
        $this->assertSame('paid', $bill->fresh()->status);
    }

    public function test_master_pause_stops_automatic_sends_and_does_not_replay_owner_queue(): void
    {
        Http::fake();
        $pid = $this->lease->property_id;
        Settings::set($pid, 'wa_auto', true);
        $this->submit($this->makeBill('2026-12-21'))->assertSessionHas('proof_ok');
        $this->assertDatabaseHas('owner_alerts', ['status' => 'queued']);
        $this->actingAs($this->owner)->put(route('owner.payment-settings.notifications'), [
            'automatic' => 0, 'tenant_auto' => 1, 'owner_auto' => 1,
        ])->assertSessionHas('ok');
        $this->assertDatabaseHas('owner_alerts', ['status' => 'skipped']);
        $this->assertFalse(AutoMessenger::enabled($pid));
        $this->assertFalse(OwnerDigest::enabled($pid));
        $this->assertSame(0, app(AutoMessenger::class)->run()['sent']);
        $this->assertNull(app(AutoMessenger::class)->credentialsFor($pid, $this->resident->id, '6281200001111', 'uji'));
        $this->assertNull(app(OwnerDigest::class)->run(app(BotSender::class)));
        $this->submit($this->makeBill('2027-01-21'))->assertSessionHas('proof_ok');
        $this->assertDatabaseCount('owner_alerts', 1);
        Http::assertNothingSent();
        $this->actingAs($this->owner)->put(route('owner.payment-settings.notifications'), [
            'automatic' => 1, 'tenant_auto' => 1, 'owner_auto' => 1,
        ])->assertSessionHas('ok');
        $this->assertTrue(AutoMessenger::enabled($pid));
        $this->assertNull(app(OwnerDigest::class)->run(app(BotSender::class)));
        $this->submit($this->makeBill('2027-02-21'))->assertSessionHas('proof_ok');
        $this->assertTrue(app(OwnerDigest::class)->run(app(BotSender::class)));
        Http::assertSentCount(1);
    }

    public function test_owner_and_tenant_switches_are_independent(): void
    {
        Http::fake();
        $pid = $this->lease->property_id;
        $this->actingAs($this->owner)->put(route('owner.payment-settings.notifications'), [
            'automatic' => 1, 'tenant_auto' => 1, 'owner_auto' => 0,
        ])->assertSessionHas('ok');
        $this->assertTrue(AutoMessenger::enabled($pid));
        $this->assertFalse(OwnerDigest::enabled($pid));
        $this->submit($this->makeBill('2026-12-21'));
        $this->assertDatabaseCount('owner_alerts', 0);
        $this->put(route('owner.payment-settings.notifications'), [
            'automatic' => 1, 'tenant_auto' => 0, 'owner_auto' => 1,
        ])->assertForbidden();
        $this->actingAs($this->owner)->put(route('owner.payment-settings.notifications'), [
            'automatic' => 1, 'tenant_auto' => 0, 'owner_auto' => 1,
        ])->assertSessionHas('ok');
        $this->assertTrue(OwnerDigest::enabled($pid));
        $this->assertFalse(AutoMessenger::enabled($pid));
        $this->submit($this->makeBill('2027-01-21'));
        $this->assertTrue(app(OwnerDigest::class)->run(app(BotSender::class)));
        Http::assertSentCount(1);
    }

    public function test_monthly_archive_contains_receipt_and_proof_and_preserves_originals(): void
    {
        Http::fake();
        $this->submit($this->makeBill('2026-12-21'))->assertSessionHas('proof_ok');
        $proof = TransferProof::sole();
        $this->approve($proof)->assertSessionHas('ok');
        $payment = \App\Models\Payment::sole();
        $original = Storage::disk('local')->get($proof->path);
        $receipt = $payment->receipt;
        $this->get(route('receipt.pdf', $receipt->token))->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload('Kuitansi-'.\App\Support\Finance\PdfDocument::filename($receipt->number).'.pdf');
        $this->get(route('receipt.pdf', 'not-a-token'))->assertNotFound();
        $this->get(route('transfer.show', [$proof, 'unduh' => 1]))->assertOk()->assertHeader('Content-Disposition', 'attachment; filename=bukti-transfer.png');
        $this->get(route('owner.documents', ['bulan' => '2026-12']))->assertSee('Rp 2.000.000')->assertSee('Unduh Kuitansi PDF')->assertSee('Lihat bukti transfer');
        $this->get(route('owner.documents', ['bulan' => '2027-01']))->assertDontSee($receipt->number);
        $this->get(route('owner.documents', ['bulan' => '2026-12', 'metode' => 'cash']))->assertDontSee($receipt->number);

        $this->post(route('owner.billing.pay', $this->makeBill('2026-12-20')), ['method' => 'cash', 'paid_on' => '2026-12-20'])->assertSessionHas('ok');
        $this->post(route('owner.billing.pay', $this->makeBill('2026-11-20')), ['method' => 'cash', 'paid_on' => '2026-11-20'])->assertSessionHas('ok');
        $this->get(route('owner.documents', ['bulan' => '2026-12']))->assertSee('Total 2 pembayaran sah')->assertSee('Rp 4.000.000');
        $excel = $this->get(route('owner.documents.excel', ['bulan' => '2026-12']))->assertOk()->assertDownload('Rekap-Pembayaran-2026-12.xlsx');
        $excelPath = $excel->baseResponse->getFile()->getPathname();
        ob_start();
        $excel->baseResponse->sendContent();
        ob_end_clean();
        $this->assertFileDoesNotExist($excelPath);

        $response = $this->get(route('owner.documents.archive', ['bulan' => '2026-12']))->assertOk()->assertDownload('Arsip-Pembayaran-2026-12.zip');
        $path = $response->baseResponse->getFile()->getPathname();
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($path) === true);
        $this->assertNotFalse($zip->getFromName('Rekap-Pembayaran-2026-12.xlsx'));
        $files = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $files[$zip->getNameIndex($i)] = $zip->getFromIndex($i);
        }
        $pdfs = array_filter($files, fn ($name) => str_ends_with($name, '.pdf'), ARRAY_FILTER_USE_KEY);
        $images = array_filter($files, fn ($name) => str_ends_with($name, '/Bukti-Transfer.png'), ARRAY_FILTER_USE_KEY);
        $this->assertCount(2, $pdfs);
        $this->assertStringStartsWith('%PDF-', reset($pdfs));
        $this->assertSame([$original], array_values($images));
        $zip->close();
        ob_start();
        $response->baseResponse->sendContent();
        ob_end_clean();
        $this->assertFileDoesNotExist($path);
        Storage::disk('local')->assertExists($proof->path);
        $this->assertDatabaseCount('payments', 3);
        $this->assertDatabaseCount('receipts', 3);

        $this->actingAs($this->resident)->get(route('owner.documents.archive', ['bulan' => '2026-12']))->assertForbidden();
        $this->get(route('owner.documents.excel', ['bulan' => '2026-12']))->assertForbidden();
    }

    public function test_archive_keeps_void_records_and_cleanup_never_deletes_proof(): void
    {
        Http::fake();
        $this->submit($this->makeBill('2026-12-21'));
        $proof = TransferProof::sole();
        $this->approve($proof)->assertSessionHas('ok');
        $payment = \App\Models\Payment::sole();
        $this->post(route('owner.payments.void', $payment), ['reason' => 'Koreksi nominal'])->assertSessionHas('ok');
        $this->get(route('owner.documents', ['bulan' => '2026-12']))->assertSee('Dibatalkan')->assertSee('Koreksi nominal')->assertSee('Total 0 pembayaran sah');
        $this->delete(route('owner.documents.destroy', $payment))->assertSessionHasErrors('doc');
        $this->assertDatabaseCount('receipts', 1);
        $response = $this->get(route('owner.documents.archive', ['bulan' => '2026-12']))->assertOk();
        $path = $response->baseResponse->getFile()->getPathname();
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($path) === true);
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }
        $this->assertStringContainsString('DIBATALKAN', implode(' ', $names));
        $zip->close();

        $disk = Storage::disk('local');
        $old = \App\Support\Finance\MonthlyArchive::TEMP_DIR.'/'.\Illuminate\Support\Str::uuid().'.zip';
        $disk->put($old, 'test');
        touch($disk->path($old), now()->subDays(2)->timestamp);
        $this->artisan('sodentna:clean-archives')->assertSuccessful();
        $disk->assertMissing($old);
        $disk->assertExists($proof->path);
        @unlink($path);
    }

    public function test_two_transfer_proofs_make_two_actual_receipts(): void
    {
        Http::fake();
        $bill = $this->makeBill('2026-12-21');
        $bill->update(['kind'=>'first','rent_amount'=>1500000,'deposit_amount'=>500000,'total_amount'=>2000000]);
        $this->submit($bill)->assertSessionHas('proof_ok');
        $first = TransferProof::where('status','pending')->sole();
        $this->actingAs($this->owner)->post(route('owner.transfer.review', $first), [
            'decision'=>'approve','checked'=>1,'paid_on'=>'2026-12-21','rent_amount'=>1500000,
            'deposit_amount'=>100000,'expected_rent'=>1500000,'expected_deposit'=>500000,'deposit_due_date'=>'2027-01-01',
        ])->assertSessionHas('ok');
        $this->assertSame('unpaid', $bill->fresh()->status);
        $this->assertSame(400000, $bill->fresh()->remaining());
        $this->actingAs($this->resident)->get(route('tenant.bills'))->assertOk()->assertSee('Sisa tagihan Rp 400.000')->assertSee('Lihat Kuitansi');
        $this->travelTo(Carbon::parse('2027-01-01 10:00:00','Asia/Jakarta'));
        $this->submit($bill)->assertSessionHas('proof_ok');
        $second = TransferProof::where('status','pending')->sole();
        $this->actingAs($this->owner)->post(route('owner.transfer.review', $second), [
            'decision'=>'approve','checked'=>1,'paid_on'=>'2027-01-01','rent_amount'=>0,
            'deposit_amount'=>400000,'expected_rent'=>0,'expected_deposit'=>400000,
        ])->assertSessionHas('ok');
        $this->assertSame('paid', $bill->fresh()->status);
        $this->assertCount(2, $bill->payments);
        $this->assertNotSame($first->fresh()->payment_id, $second->fresh()->payment_id);
        $this->assertDatabaseCount('receipts', 2);
    }
}
