<?php

namespace Tests\Feature;

use App\Actions\GenerateInvoices;
use App\Actions\RecordPayment;
use App\Models\HandoverInvitation;
use App\Models\Floor;
use App\Models\Invoice;
use App\Models\Property;
use App\Models\Rental;
use App\Models\RentalApplication;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Finance\DepositBalance;
use App\Support\Finance\Ledger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HandoverInvitationTest extends TestCase
{
    use RefreshDatabase;

    private const SIG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-29 10:00:00', 'Asia/Jakarta'));
        Storage::fake();
        Http::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function world(): array
    {
        $p = Property::create(['name'=>'Kos Uji', 'slug'=>'uji']);
        $owner = User::create(['name'=>'Pengelola','phone'=>'6281200000010','role'=>'owner','password'=>'uji123456']);
        $owner->properties()->attach($p);
        $f = Floor::create(['property_id'=>$p->id,'name'=>'Lantai 1']);
        $t = RoomType::create(['property_id'=>$p->id,'name'=>'Standar','capacity'=>2,'rate_one'=>1500000,'rate_two'=>2000000,'deposit_amount'=>500000]);
        $room = Room::create(['property_id'=>$p->id,'floor_id'=>$f->id,'room_type_id'=>$t->id,'code'=>'8','status'=>'occupied']);
        $oldUser = User::create(['name'=>'Lama','phone'=>'6281200000020','role'=>'tenant','password'=>'lama123456']);
        $tenant = Tenant::create(['property_id'=>$p->id,'user_id'=>$oldUser->id,'phone'=>$oldUser->phone,'name'=>'Lama','status'=>'active']);
        $old = Rental::create(['property_id'=>$p->id,'tenant_id'=>$tenant->id,'room_id'=>$room->id,'mode'=>'monthly','occupants'=>1,
            'start_date'=>'2026-12-06','rate'=>1500000,'deposit_amount'=>500000,'billing_anchor_day'=>6,'next_due_date'=>'2027-01-06','status'=>'active']);
        $invoice = app(GenerateInvoices::class)->firstInvoice($old);
        app(RecordPayment::class)->handle($invoice, ['paid_on'=>'2026-12-06','method'=>'cash'], $owner);
        return [$p,$owner,$old,$room,$oldUser];
    }

    private function invite(User $owner, Rental $old, array $override = []): HandoverInvitation
    {
        $this->actingAs($owner)->post(route('owner.rentals.handover.invite',$old), $override + [
            'phone'=>'081200000030','handed_over_on'=>'2026-12-29','next_due_date'=>'2027-01-06',
        ])->assertSessionHasNoErrors();
        return HandoverInvitation::latest('id')->firstOrFail();
    }

    private function guest(): void
    {
        Auth::guard('web')->logout();
        $this->app['auth']->forgetGuards();
    }

    private function payload(array $extra = []): array
    {
        return $extra + ['plan'=>'daily','room_id'=>9999,'start_date'=>'2030-01-01','payment_method'=>'transfer',
            'name'=>'Pengganti','phone'=>'081200000030','id_number'=>'3171000000000001','address'=>'Jl. Uji',
            'birth_place'=>'Batam','birth_date'=>'2000-01-01','job_choice'=>'Karyawan','institution'=>'PT Uji',
            'emergency_name'=>'Ibu','emergency_relation'=>'Ibu','emergency_phone'=>'081200000040','emergency_address'=>'Jl. Uji',
            'id_doc'=>UploadedFile::fake()->create('ktp.pdf',10,'application/pdf'),
            'consent'=>1,'handover_consent'=>1,'signature'=>self::SIG];
    }

    private function submit(HandoverInvitation $invite): RentalApplication
    {
        $this->guest();
        $this->post($invite->link(),$this->payload())->assertSessionHasNoErrors()->assertSessionHas('done');
        return RentalApplication::withoutGlobalScopes()->where('handover_invitation_id',$invite->id)->firstOrFail();
    }

    public function test_full_handover_invitation_keeps_room_rent_and_cash_consistent(): void
    {
        [$p,$owner,$old,$room,$oldUser] = $this->world();
        $invite = $this->invite($owner,$old);
        $this->get(route('owner.rentals.handover.form',$old))->assertOk()->assertSee('Kirim tautan via WA');
        $this->guest();
        $this->get($invite->link())->assertOk()->assertSee('Formulir Penghuni Pengganti')->assertSee('Pembayaran awal baru')->assertDontSee('Pilih Jenis Sewa');
        $this->post($invite->link(),$this->payload(['phone'=>'081200000099']))->assertSessionHasErrors('phone');
        $a = $this->submit($invite);
        $this->assertSame($room->id,$a->room_id);
        $this->assertSame('monthly',$a->mode);
        $this->assertSame('2026-12-29',$a->start_date->toDateString());
        $this->assertSame('active',$old->fresh()->status);
        $this->assertDatabaseCount('users',2);
        $this->assertDatabaseCount('rentals',1);
        Storage::assertExists($a->id_doc_path);
        $this->assertCount(19,json_decode($a->rules_text,true));
        $this->get($invite->link())->assertStatus(410);
        $this->post($invite->link(),$this->payload())->assertStatus(410);
        $this->actingAs($owner)->post(route('owner.form.save'),['owner_name'=>'Pengelola','signature'=>self::SIG])->assertSessionHasNoErrors();
        $this->get(route('owner.applications.show',$a))->assertOk()->assertSee('Setujui &amp; alihkan penghuni',false);
        $this->get(route('owner.applications.form',$a))->assertOk()->assertSee('PERNYATAAN PENGALIHAN SEWA')->assertDontSee('alt="Tanda tangan pemilik"',false);
        $this->post(route('owner.applications.approve',$a))->assertSessionHasErrors('confirm_handover');

        $this->post(route('owner.applications.approve',$a),['confirm_handover'=>1])->assertSessionHasNoErrors()->assertSessionHas('credentials');
        $credentials = session('credentials');
        $new = Rental::where('application_id',$a->id)->sole();
        $this->assertSame('ended',$old->fresh()->status);
        $this->assertSame('former',$old->tenant->fresh()->status);
        $this->assertSame('active',$new->status);
        $this->assertSame('occupied',$room->fresh()->status);
        $this->assertSame('2027-01-06',$new->next_due_date->toDateString());
        $this->assertSame(6,(int)$new->billing_anchor_day);
        $this->assertSame(0,DepositBalance::received($old->fresh()));
        $this->assertSame(500000,DepositBalance::received($new));
        $this->assertDatabaseCount('payments',1);
        $this->assertDatabaseCount('invoices',1);
        $this->assertDatabaseCount('deposit_settlements',0);
        $this->assertSame(2000000,Ledger::statement($p->id,Carbon::parse('2026-12-01'),Carbon::parse('2026-12-31'))['totals']['in']);
        $this->assertNotSame($oldUser->id,$new->tenant->user_id);
        $this->assertTrue(Hash::check($credentials['password'],$new->tenant->user->password));
        $this->assertSame('approved',$a->fresh()->status);
        $this->get(route('owner.applications.form',$a))->assertOk()->assertSee('alt="Tanda tangan pemilik"',false)->assertSee('Tanggal persetujuan pengelola');
        $this->get(route('owner.applications.form',[$a,'unduh'=>1]))->assertOk()->assertHeader('Content-Type','application/pdf');
        $this->get(route('owner.tenants.show',$old->tenant))->assertOk()->assertSee('Unduh formulir pengalihan');
        $this->post(route('owner.applications.approve',$a),['confirm_handover'=>1])->assertSessionHasErrors();
        $this->assertDatabaseCount('rental_handovers',1);
        Carbon::setTestNow(Carbon::parse('2027-01-03 10:00:00','Asia/Jakarta'));
        app(GenerateInvoices::class)->run($p->id);
        $bill = $new->invoices()->sole();
        $this->assertSame('2027-01-06',$bill->due_date->toDateString());
        $this->assertSame(1500000,(int)$bill->total_amount);
        $this->assertSame(0,(int)$bill->deposit_amount);
        $this->guest();
        $this->post('/masuk',['login'=>$credentials['username'],'password'=>$credentials['password']])->assertRedirect(route('tenant.home'));
        $this->assertAuthenticatedAs($new->tenant->user);
        $this->get(route('tenant.home'))->assertOk();
        $this->get(route('tenant.bills'))->assertOk()->assertSee($bill->number);
        $this->actingAs($oldUser)->get(route('tenant.bills'))->assertOk()->assertDontSee($bill->number);
    }

    public function test_invitation_requires_signature_can_be_revoked_and_expires(): void
    {
        [, $owner,$old] = $this->world();
        $invite = $this->invite($owner,$old);
        $this->get(route('site.handover.apply',$invite))->assertForbidden();
        $this->get($invite->link().'&tampered=1')->assertForbidden();
        $this->delete(route('owner.rentals.handover.revoke',$invite))->assertSessionHasNoErrors();
        $this->get($invite->link())->assertStatus(410);
        $next = $this->invite($owner,$old);
        $this->guest();
        Carbon::setTestNow(Carbon::now()->addDays(8));
        $this->get($next->link())->assertForbidden();
        $this->assertDatabaseCount('rental_applications',0);
    }

    public function test_reject_does_not_change_tenancy_and_new_link_can_be_created(): void
    {
        [, $owner,$old] = $this->world();
        $invite = $this->invite($owner,$old);
        $a = $this->submit($invite);
        $this->actingAs($owner)->post(route('owner.applications.reject',$a),['reason'=>'Identitas belum lengkap'])->assertSessionHasNoErrors();
        $this->assertSame('rejected',$a->fresh()->status);
        $this->assertSame('active',$old->fresh()->status);
        $this->assertDatabaseCount('rentals',1);
        $this->assertDatabaseCount('users',2);
        $new = $this->invite($owner,$old);
        $this->assertNotSame($invite->id,$new->id);
    }

    public function test_stale_terms_and_cross_property_owner_cannot_approve(): void
    {
        [, $owner,$old] = $this->world();
        $invite = $this->invite($owner,$old);
        $a = $this->submit($invite);
        $other = User::create(['name'=>'Lain','phone'=>'6281200000060','role'=>'owner','password'=>'abc123456']);
        $p2 = Property::create(['name'=>'Lain','slug'=>'lain']);
        $other->properties()->attach($p2);
        $this->actingAs($other)->post(route('owner.applications.approve',$a),['confirm_handover'=>1])->assertNotFound();
        $this->actingAs($owner);
        $old->update(['rate'=>1600000]);
        $this->post(route('owner.applications.approve',$a),['confirm_handover'=>1])->assertSessionHasErrors();
        $this->assertSame('pending',$a->fresh()->status);
        $this->assertSame('active',$old->fresh()->status);
        $this->assertDatabaseCount('rental_handovers',0);
    }

    public function test_missing_consent_and_normal_application_do_not_bypass_signed_handover(): void
    {
        [, $owner,$old,$room] = $this->world();
        $invite = $this->invite($owner,$old);
        $this->guest();
        $this->post(route('site.apply.store'),$this->payload(['plan'=>'one','room_id'=>$room->id,'start_date'=>'2026-12-29','handover_invitation_id'=>$invite->id]))->assertSessionHasErrors('room_id');
        $this->post($invite->link(),$this->payload(['handover_consent'=>0]))->assertSessionHasErrors('handover_consent');
        $this->assertDatabaseCount('rental_applications',0);
        $this->assertSame('active',$old->fresh()->status);
    }

}
