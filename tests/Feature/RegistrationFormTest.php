<?php

namespace Tests\Feature;

use App\Models\Floor;
use App\Models\Property;
use App\Models\RentalApplication;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Kos\Rules;
use App\Support\Kos\Terbilang;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrationFormTest extends TestCase
{
    use RefreshDatabase;

    private const SIG = ApplicationFlowTest::SIG;

    private function world(): array
    {
        $p = Property::create(['name' => 'Kos A', 'slug' => 'a', 'address' => 'Jl. Kartini VI No. A4, Batam']);
        $owner = User::create(['name' => 'Pengelola', 'phone' => '6281200000150', 'role' => 'owner', 'password' => 'rahasia123']);
        $owner->properties()->attach($p->id);
        $f = Floor::create(['property_id' => $p->id, 'name' => 'Lantai 1']);
        $t = RoomType::create(['property_id' => $p->id, 'name' => 'Standar', 'capacity' => 2, 'rate_one' => 1500000, 'rate_two' => 2000000, 'deposit_amount' => 500000, 'allows_daily' => true, 'daily_rate' => 150000]);
        $room = Room::create(['property_id' => $p->id, 'floor_id' => $f->id, 'room_type_id' => $t->id, 'code' => '101', 'status' => 'available']);

        return [$p, $owner, $room, $t];
    }

    private function payload(string $plan, Room $room, array $o = []): array
    {
        $b = ['plan' => $plan, 'room_id' => $room->id, 'start_date' => '2030-01-05', 'payment_method' => 'transfer', 'name' => 'Budi Santoso', 'id_number' => '3171000000000001',
            'phone' => '0812-3456-7890', 'address' => 'Jl. A', 'emergency_name' => 'Ibu', 'emergency_relation' => 'Ibu', 'emergency_phone' => '081200000099',
            'id_doc' => UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf'), 'consent' => 1, 'signature' => self::SIG];
        if ($plan !== 'daily') $b += ['birth_place' => 'Batam', 'birth_date' => '2000-01-01', 'job_choice' => 'Karyawan', 'institution' => 'PT A', 'emergency_address' => 'Jl. B', 'religion' => 'Islam'];
        if ($plan === 'two') $b += ['name_2' => 'Dimas Arya', 'couple_ack' => 1];
        if ($plan === 'daily') $b += ['end_date' => '2030-01-08'];

        return $o + $b;
    }

    public function test_terbilang_writes_amounts_in_indonesian(): void
    {
        foreach ([500000 => 'lima ratus ribu rupiah', 1500000 => 'satu juta lima ratus ribu rupiah', 2000000 => 'dua juta rupiah', 150000 => 'seratus lima puluh ribu rupiah',
                  45000 => 'empat puluh lima ribu rupiah', 1000 => 'seribu rupiah', 11 => 'sebelas rupiah', 12 => 'dua belas rupiah', 100 => 'seratus rupiah', 0 => 'nol rupiah'] as $n => $words) {
            $this->assertSame($words, Terbilang::rupiah($n));
        }
        $this->assertSame('Rp500.000 (lima ratus ribu rupiah)', Terbilang::money(500000));
    }

    public function test_the_printed_rules_follow_the_owners_form(): void
    {
        $dep = Terbilang::money(500000);
        $one = Rules::forOccupants(1, $dep);
        $two = Rules::forOccupants(2, $dep);
        $this->assertCount(19, $one);
        $this->assertSame($one, $two);
        $this->assertStringContainsString('fotokopi KTP', $one[0]);
        $this->assertStringContainsString('Surat Nikah Asli', $one[1]);
        $this->assertStringContainsString('deposit sebesar Rp500.000 (lima ratus ribu rupiah)', $one[13]);
        $this->assertStringContainsString('poin 13', $one[13]);
    }

    public function test_application_keeps_the_signature_and_the_exact_rules_that_were_shown(): void
    {
        Storage::fake();
        [, , $room] = $this->world();

        $this->post(route('site.apply.store'), $this->payload('one', $room))->assertSessionHasNoErrors();

        $a = RentalApplication::withoutGlobalScopes()->firstOrFail();
        Storage::assertExists($a->signature_path);
        $this->assertStringStartsWith("\x89PNG", Storage::get($a->signature_path));
        $rules = json_decode($a->rules_text, true);
        $this->assertCount(19, $rules);
        $this->assertStringContainsString('Rp500.000 (lima ratus ribu rupiah)', $rules[13]);
        $this->assertNotNull($a->consent_ip);
        $this->assertSame('Islam', $a->religion);
    }

    public function test_a_missing_or_fake_signature_is_rejected(): void
    {
        [, , $room] = $this->world();

        $this->post(route('site.apply.store'), $this->payload('one', $room, ['signature' => '']))->assertSessionHasErrors('signature');
        $this->post(route('site.apply.store'), $this->payload('one', $room, ['signature' => 'data:image/png;base64,bm90IGEgcG5n']))->assertSessionHasErrors('signature');
        $this->post(route('site.apply.store'), $this->payload('one', $room, ['signature' => 'data:image/png;base64,' . str_repeat('A', 450000)]))->assertSessionHasErrors('signature');
        $this->post(route('site.apply.store'), $this->payload('one', $room, ['consent' => null]))->assertSessionHasErrors('consent');
        $this->assertDatabaseCount('rental_applications', 0);
    }

    public function test_the_apply_page_shows_the_rules_and_the_signature_pad(): void
    {
        $this->world();
        $this->get('/pengajuan-sewa')
            ->assertOk()
            ->assertSee('Peraturan Kos & Pernyataan Persetujuan')
            ->assertSee('Penghuni wajib menyerahkan fotokopi KTP yang masih berlaku.')
            ->assertSee('Saya menyatakan bahwa seluruh data yang saya isi adalah benar')
            ->assertSee('name="consent" value="1" required', false)
            ->assertSee('Tanda Tangan Calon Penghuni')
            ->assertSee('<canvas', false)
            ->assertSee('name="signature"', false)
            ->assertSee('Reset tanda tangan');
    }

    public function test_owner_prints_the_form_and_signs_only_after_approval(): void
    {
        Storage::fake();
        [$p, $owner, $room] = $this->world();
        $this->actingAs($owner);
        $this->post(route('owner.form.save'), ['owner_name' => 'Pengelola', 'emergency_phone' => '081364449270', 'couples_forbidden' => 1, 'signature' => self::SIG])->assertSessionHasNoErrors();
        auth()->logout();
        $this->post(route('site.apply.store'), $this->payload('two', $room));
        $app = RentalApplication::withoutGlobalScopes()->firstOrFail();

        $this->actingAs($owner);
        $html = $this->get(route('owner.applications.form', $app))->assertOk()->assertSee('FORMULIR')->assertSee('A. DATA PRIBADI PENGHUNI')->assertSee('Nama Lengkap 1')->assertSee('Budi Santoso')
            ->assertSee('Dimas Arya')->assertSee('D. PERATURAN KOS-KOSAN')->assertSee('Teman tidak diperkenankan menginap')->assertSee('E. PERNYATAAN PENGHUNI')->assertSee('Pengelola')
            ->assertSee('Rp 2.000.000')->assertSee('Rp500.000 (lima ratus ribu rupiah)', false)->getContent();
        $this->assertSame(1, substr_count($html, 'data:image/png'));        // tenant's signature only

        $this->post(route('owner.applications.approve', $app), []);
        $html = $this->get(route('owner.applications.form', $app))->getContent();
        $this->assertSame(2, substr_count($html, 'data:image/png'));        // + the owner's signature
        $pdf = $this->get(route('owner.applications.form', [$app, 'unduh' => 1]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $pdf->assertDownload('Formulir-Budi-Santoso-Kamar-'.$room->code.'.pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->assertMatchesRegularExpression('/\/Count 3\b/', $pdf->getContent());

    }

    public function test_rejected_application_has_no_owner_signature_in_print_or_pdf(): void
    {
        Storage::fake();
        [$p, $owner, $room] = $this->world();
        $this->actingAs($owner)->post(route('owner.form.save'), ['owner_name' => 'Pengelola', 'signature' => self::SIG])->assertSessionHasNoErrors();
        auth()->logout();
        $this->post(route('site.apply.store'), $this->payload('two', $room))->assertSessionHasNoErrors();
        $application = RentalApplication::withoutGlobalScopes()->firstOrFail();
        $application->update(['status' => 'rejected']);
        $response = $this->actingAs($owner)->get(route('owner.applications.form', $application))->assertOk();
        $response->assertDontSee('alt="Tanda tangan pemilik"', false);
        $this->assertSame(1, substr_count($response->getContent(), 'data:image/png'));
        $this->get(route('owner.applications.form', [$application, 'unduh' => 1]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_tenant_file_for_a_tenant_without_an_application_is_a_blank_form_to_sign_by_hand(): void
    {
        [$p, $owner, $room, $t] = $this->world();
        $room->update(['status' => 'occupied']);
        $tenant = Tenant::create(['property_id' => $p->id, 'name' => 'Alma Rikhafinata', 'phone' => '6281300000101', 'status' => 'active', 'job' => 'Mahasiswa']);
        \App\Models\Rental::create(['property_id' => $p->id, 'tenant_id' => $tenant->id, 'room_id' => $room->id, 'mode' => 'monthly', 'occupants' => 1, 'start_date' => '2026-08-05',
            'rate' => 1500000, 'deposit_amount' => 500000, 'billing_anchor_day' => 5, 'status' => 'active']);

        $html = $this->actingAs($owner)->get(route('owner.tenants.form', $tenant))->assertOk()->assertSee('Alma Rikhafinata')->assertSee('Rp 1.500.000')->getContent();
        $this->assertSame(0, substr_count($html, 'data:image/png'));
        $this->get(route('owner.tenants.show', $tenant))->assertOk()->assertSee(route('owner.tenants.form', $tenant), false); // the tenant page still links to the printable form
    }

    public function test_old_couples_setting_no_longer_blocks_applications(): void
    {
        Storage::fake();
        [$p, $owner, $room] = $this->world();
        Settings::set($p->id, 'couples_forbidden', true);
        $this->get(route('site.apply'))->assertOk()->assertDontSee('couple_ack')->assertSee('Surat Nikah Asli');

        $this->post(route('site.apply.store'), $this->payload('two', $room, ['couple_ack' => null]))->assertSessionHasNoErrors(); // no pledge needed any more
        $rules = json_decode(RentalApplication::withoutGlobalScopes()->firstOrFail()->rules_text, true);
        $this->assertStringContainsString('Surat Nikah Asli', $rules[1]);
    }

    public function test_form_settings_validate_the_owner_signature(): void
    {
        [, $owner] = $this->world();
        $this->actingAs($owner);

        $this->post(route('owner.form.save'), ['owner_name' => 'Pengelola', 'signature' => 'bukan-gambar'])->assertSessionHasErrors('signature');
        $this->post(route('owner.form.save'), ['owner_name' => ''])->assertSessionHasErrors('owner_name');
        $this->get(route('owner.form.settings'))->assertOk()->assertSee('Tanda tangan pemilik');
    }

    public function test_random_password_works_for_login_and_the_portal_nudges_a_change(): void
    {
        Storage::fake();
        [, $owner, $room] = $this->world();
        $this->post(route('site.apply.store'), $this->payload('one', $room));
        $app = RentalApplication::withoutGlobalScopes()->firstOrFail();

        $this->actingAs($owner)->post(route('owner.applications.approve', $app), []);
        $cred = session('credentials');
        auth()->logout();

        $this->post('/masuk', ['login' => $cred['username'], 'password' => $cred['password']])->assertRedirect(route('tenant.home'));
        $this->get('/penghuni')->assertOk()->assertSee('masih memakai kata sandi dari pengelola');

        $this->put('/penghuni/profil/kata-sandi', ['current_password' => $cred['password'], 'password' => 'kata-sandiku-1', 'password_confirmation' => 'kata-sandiku-1'])->assertSessionHasNoErrors();
        $user = User::where('phone', '6281234567890')->firstOrFail();
        $this->assertNotNull($user->password_changed_at);
        $this->get('/penghuni')->assertOk()->assertDontSee('masih memakai kata sandi dari pengelola');
    }

    public function test_owner_can_reset_a_password_and_the_old_one_stops_working(): void
    {
        Storage::fake();
        [, $owner, $room] = $this->world();
        $this->post(route('site.apply.store'), $this->payload('one', $room));
        $app = RentalApplication::withoutGlobalScopes()->firstOrFail();
        $this->actingAs($owner)->post(route('owner.applications.approve', $app), []);
        $first = session('credentials')['password'];

        $this->post(route('owner.applications.invitation', $app))->assertSessionHas('credentials');
        $second = session('credentials');
        $user = User::where('phone', '6281234567890')->firstOrFail();

        $this->assertNotSame($first, $second['password']);
        $this->assertFalse(Hash::check($first, $user->password));
        $this->assertTrue(Hash::check($second['password'], $user->password));
        $this->assertStringContainsString(rawurlencode($second['password']), $second['wa']);   // goes into the WhatsApp message
        $this->assertDatabaseMissing('message_logs', ['kind' => 'account']);                     // the password is never written to logs
    }
}
