<?php

namespace Tests\Feature;

use App\Actions\GenerateInvoices;
use App\Actions\RecordPayment;
use App\Actions\VoidPayment;
use App\Models\Floor;
use App\Models\Invoice;
use App\Models\MessageLog;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Receipt;
use App\Models\Rental;
use App\Models\RentalApplication;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Tenant;
use App\Models\User;
use App\Support\BillingSchedule;
use App\Support\InvoiceState;
use App\Support\Finance\ReceiptDocument;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    private function world(): array
    {
        $p = Property::create(['name' => 'Kos A', 'slug' => 'a', 'address' => 'Jl. A']);
        $owner = User::create(['name' => 'Pemilik', 'phone' => '6281200000060', 'role' => 'owner', 'password' => 'rahasia123']);
        $owner->properties()->attach($p->id);
        $f = Floor::create(['property_id' => $p->id, 'name' => 'Lantai 1']);
        $t = RoomType::create(['property_id' => $p->id, 'name' => 'Standar', 'capacity' => 2, 'rate_one' => 1500000, 'rate_two' => 2000000, 'deposit_amount' => 500000]);
        $room = Room::create(['property_id' => $p->id, 'floor_id' => $f->id, 'room_type_id' => $t->id, 'code' => '101', 'status' => 'occupied']);

        return [$p, $owner, $room, $t];
    }

    private function rental(Property $p, Room $room, string $name = 'Alma', string $phone = '6281300000101', array $o = []): Rental
    {
        $tenant = Tenant::create(['property_id' => $p->id, 'name' => $name, 'phone' => $phone, 'id_number' => '3171000000000001', 'status' => 'active']);

        return Rental::create($o + ['property_id' => $p->id, 'tenant_id' => $tenant->id, 'room_id' => $room->id, 'mode' => 'monthly', 'occupants' => 1,
            'start_date' => '2026-08-05', 'rate' => 1500000, 'deposit_amount' => 500000, 'billing_anchor_day' => 5, 'status' => 'active']);
    }

    private function invoice(Rental $r, int $offsetDays, array $o = []): Invoice
    {
        $due = Carbon::today('Asia/Jakarta')->addDays($offsetDays);

        return Invoice::create($o + ['property_id' => $r->property_id, 'rental_id' => $r->id, 'number' => 'INV-T-' . random_int(10000, 99999), 'kind' => 'monthly',
            'period_start' => $due->toDateString(), 'period_end' => $due->copy()->addMonth()->subDay()->toDateString(), 'due_date' => $due->toDateString(),
            'rent_amount' => 1500000, 'deposit_amount' => 0, 'total_amount' => 1500000, 'status' => 'unpaid']);
    }

    public function test_due_dates_follow_the_move_in_day_even_for_short_months(): void
    {
        $this->assertSame('2027-02-28', BillingSchedule::nextAfter(Carbon::parse('2027-01-31'), 31)->toDateString());
        $this->assertSame('2027-03-31', BillingSchedule::nextAfter(Carbon::parse('2027-02-28'), 31)->toDateString());
        $this->assertSame('2027-02-28', BillingSchedule::nextAfter(Carbon::parse('2027-01-30'), 30)->toDateString());
        $this->assertSame('2028-02-29', BillingSchedule::nextAfter(Carbon::parse('2028-01-31'), 31)->toDateString()); // leap year

        $today = Carbon::parse('2026-11-14', 'Asia/Jakarta');
        $this->assertSame('2026-12-01', BillingSchedule::upcoming($today, 1)->toDateString());
        $this->assertSame('2026-12-14', BillingSchedule::upcoming($today, 14)->toDateString()); // strictly after today
        $this->assertSame('2026-11-20', BillingSchedule::upcoming($today, 20)->toDateString());
    }

    public function test_generator_creates_each_period_once_and_advances_the_schedule(): void
    {
        [$p, , $room] = $this->world();
        $due = Carbon::today('Asia/Jakarta')->addDays(3);
        $r = $this->rental($p, $room, 'Alma', '6281300000101', ['next_due_date' => $due->toDateString(), 'billing_anchor_day' => $due->day]);

        $this->assertSame(1, app(GenerateInvoices::class)->run());
        $this->assertSame(0, app(GenerateInvoices::class)->run()); // idempotent

        $inv = Invoice::firstOrFail();
        $this->assertSame($due->toDateString(), $inv->due_date->toDateString());
        $this->assertSame(1500000, (int) $inv->total_amount);
        $this->assertStringStartsWith('INV-', $inv->number);
        $this->assertSame(BillingSchedule::nextAfter($due, $due->day)->toDateString(), $r->fresh()->next_due_date->toDateString());
    }

    public function test_generator_catches_up_missed_months(): void
    {
        [$p, , $room] = $this->world();
        $due = Carbon::today('Asia/Jakarta')->subDays(40);
        $this->rental($p, $room, 'Alma', '6281300000101', ['next_due_date' => $due->toDateString(), 'billing_anchor_day' => $due->day]);

        $this->assertSame(2, app(GenerateInvoices::class)->run());
    }

    public function test_invoice_states(): void
    {
        [$p, , $room] = $this->world();
        $r = $this->rental($p, $room);

        $this->assertSame('Belum Jatuh Tempo', InvoiceState::of($this->invoice($r, 5))['label']);
        $outside = InvoiceState::of($this->invoice($r, 4));
        $this->assertSame('later', $outside['key']);
        $this->assertNull($outside['action']);
        foreach ([3, 2, 1] as $days) {
            $state = InvoiceState::of($this->invoice($r, $days));
            $this->assertSame('h3', $state['key']);
            $this->assertSame('H-3', $state['label']);
            $this->assertSame('reminder', $state['action']);
        }
        $this->assertSame('reminder', InvoiceState::of($this->invoice($r, 2, ['kind' => 'daily']))['action']);
        $this->assertSame('Jatuh Tempo', InvoiceState::of($this->invoice($r, 0))['label']);
        $this->assertSame('Terlambat', InvoiceState::of($this->invoice($r, -3))['label']);
        $this->assertSame('Lunas', InvoiceState::of($this->invoice($r, -9, ['status' => 'paid']))['label']);
        $this->assertNull(InvoiceState::of($this->invoice($r, -12, ['status' => 'void']))['action']);
    }

    public function test_approving_an_application_creates_the_first_invoice_with_deposit(): void
    {
        [$p, $owner, $room, $t] = $this->world();
        $room->update(['status' => 'available']);
        $app = RentalApplication::create([
            'property_id' => $p->id, 'code' => 'SDN-11111', 'room_type_id' => $t->id, 'room_id' => $room->id, 'mode' => 'monthly', 'occupants' => 2,
            'start_date' => '2030-01-31', 'payment_method' => 'transfer', 'name' => 'Budi', 'phone' => '6281234567890', 'birth_place' => 'Batam', 'birth_date' => '2000-01-01',
            'address' => 'Jl. A', 'id_number' => '3171000000000001', 'job' => 'Karyawan', 'institution' => 'PT A', 'emergency_name' => 'Ibu', 'emergency_relation' => 'Ibu',
            'emergency_phone' => '6281200000099', 'emergency_address' => 'Jl. B', 'id_doc_path' => 'identitas/x.jpg', 'consented_at' => now(), 'status' => 'pending',
        ]);

        $this->actingAs($owner)->post(route('owner.applications.approve', $app), [])->assertSessionHasNoErrors();

        $inv = Invoice::firstOrFail();
        $this->assertSame('first', $inv->kind);
        $this->assertSame(2500000, (int) $inv->total_amount); // 2 persons: Rp2.000.000 + Rp500.000 deposit
        $this->assertSame(500000, (int) $inv->deposit_amount);
        $this->assertSame('2030-02-28', Rental::firstOrFail()->next_due_date->toDateString()); // move-in on the 31st
    }

    public function test_recording_a_payment_creates_receipt_once(): void
    {
        [$p, $owner, $room] = $this->world();
        $inv = $this->invoice($this->rental($p, $room), 0, ['kind' => 'first', 'rent_amount' => 1500000, 'deposit_amount' => 500000, 'total_amount' => 2000000]);
        $this->actingAs($owner);
        $today = Carbon::today('Asia/Jakarta')->toDateString();

        $this->post(route('owner.billing.pay', $inv), ['paid_on' => $today, 'method' => 'cash'])->assertSessionHasNoErrors();
        $this->post(route('owner.billing.pay', $inv), ['paid_on' => $today, 'method' => 'cash'])->assertSessionHasErrors('paid_on'); // double click

        $this->assertSame('paid', $inv->fresh()->status);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('receipts', 1);
        $pay = Payment::firstOrFail();
        $this->assertSame([2000000, 1500000, 500000], [(int) $pay->amount, (int) $pay->rent_amount, (int) $pay->deposit_amount]); // deposit kept apart from rent
        $this->assertMatchesRegularExpression('#^\d{3}/KSA/\d{2}/\d{4}$#', Receipt::firstOrFail()->number);
    }

    public function test_payment_date_cannot_be_in_the_future(): void
    {
        [$p, $owner, $room] = $this->world();
        $inv = $this->invoice($this->rental($p, $room), 0);

        $this->actingAs($owner)->post(route('owner.billing.pay', $inv), ['paid_on' => Carbon::today('Asia/Jakarta')->addDays(3)->toDateString(), 'method' => 'transfer'])->assertSessionHasErrors('paid_on');
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_cancelled_invoice_cannot_be_paid_and_paid_one_cannot_be_cancelled(): void
    {
        [$p, $owner, $room] = $this->world();
        $r = $this->rental($p, $room);
        $a = $this->invoice($r, 3);
        $b = $this->invoice($r, -4);
        $today = Carbon::today('Asia/Jakarta')->toDateString();
        $this->actingAs($owner);

        $this->post(route('owner.billing.void', $a), ['reason' => 'Salah tagih'])->assertSessionHas('ok');
        $this->post(route('owner.billing.pay', $a), ['paid_on' => $today, 'method' => 'cash'])->assertSessionHasErrors('paid_on');

        $this->post(route('owner.billing.pay', $b), ['paid_on' => $today, 'method' => 'cash']);
        $this->post(route('owner.billing.void', $b), ['reason' => 'Coba'])->assertSessionHas('err');
        $this->assertSame('paid', $b->fresh()->status);
    }

    public function test_whatsapp_button_logs_the_click_and_only_allows_the_current_stage(): void
    {
        [$p, $owner, $room] = $this->world();
        $r = $this->rental($p, $room, 'Alma Rikhafinata', '081300000101');
        $due = $this->invoice($r, 0);
        $this->actingAs($owner);

        $this->post(route('owner.billing.send', [$due, 'due']))->assertRedirectContains('https://wa.me/6281300000101?text=')->assertRedirectContains('Alma');
        $this->post(route('owner.billing.send', [$due, 'overdue']))->assertStatus(422);   // wrong stage
        $this->post(route('owner.billing.send', [$due, 'receipt']))->assertStatus(422);   // not paid yet

        $log = MessageLog::firstOrFail();
        $this->assertSame(['due', 'opened', 'whatsapp_link', '6281300000101'], [$log->kind, $log->status, $log->channel, $log->to_phone]);
        $this->assertStringContainsString('Alma Rikhafinata', $log->body);
    }

    public function test_receipt_link_page_is_public_but_private_data_stays_hidden(): void
    {
        [$p, $owner, $room] = $this->world();
        $inv = $this->invoice($this->rental($p, $room, 'Alma Rikhafinata', '6281300000101'), 0);
        $this->actingAs($owner)->post(route('owner.billing.pay', $inv), ['paid_on' => Carbon::today('Asia/Jakarta')->toDateString(), 'method' => 'transfer']);
        $receipt = Receipt::firstOrFail();

        $this->post(route('owner.billing.send', [$inv, 'receipt']))->assertRedirectContains('wa.me');
        $this->assertStringContainsString('/kuitansi/' . $receipt->token, MessageLog::firstOrFail()->body);

        auth()->logout();
        $this->get('/kuitansi/' . $receipt->token)->assertOk()->assertSee('KWITANSI PEMBAYARAN')->assertSee($receipt->number)->assertSee('Alma Rikhafinata')
            ->assertDontSee('6281300000101')->assertDontSee('3171000000000001');
        $this->get('/kuitansi/token-yang-salah')->assertNotFound();
    }

    public function test_receipt_tmt_is_independent_of_the_actual_payment_or_issue_date(): void
    {
        $this->travelTo(Carbon::parse('2027-01-06 10:00:00', 'Asia/Jakarta'));
        [$property, $owner, $room] = $this->world();
        $property->update(['name' => 'Kos Sodentna Kartini 6', 'slug' => 'kartini-6', 'address' => 'Jl. Kartini VI No. A4 Sungai Harapan Batam']);
        $room->update(['code' => '9']);
        \Illuminate\Support\Facades\Storage::fake('local');
        $signature = \App\Support\Kos\Signature::store(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
        \App\Support\Settings::set($property->id, 'owner_signature', $signature);
        $rental = $this->rental($property, $room, 'Penghuni Uji', '6281300000101', ['billing_anchor_day' => 3]);
        $bill = $this->invoice($rental, 0, [
            'period_start' => '2026-12-03', 'period_end' => '2027-01-02', 'due_date' => '2026-12-03',
        ]);
        $this->actingAs($owner);
        $payment = app(RecordPayment::class)->handle($bill, ['method' => 'cash', 'paid_on' => '2027-01-05'], $owner);
        $receipt = $payment->receipt;
        $receipt->update(['issued_on' => '2027-01-06']);

        // A later correction of the entered payment date is reflected without changing the billing cycle.
        auth()->logout();
        $this->get(route('receipt.show', $receipt->token))->assertOk()
            ->assertSee('KWITANSI PEMBAYARAN')->assertSee('Nomor Kamar')->assertSee('RINCIAN PEMBAYARAN')
            ->assertSee('Periode (TMT)')->assertSee('3 Desember 2026 sd 3 Januari 2027')
            ->assertSee('Batam, 5 Januari 2027')->assertDontSee('Batam, 6 Januari 2027')
            ->assertSee('Terbilang')->assertSee('Satu Juta Lima Ratus Ribu Rupiah')
            ->assertSee('Jl. Kartini VI No. A4 Sungai Harapan Batam')
            ->assertSee('Tlp: 0813 6444 9270')->assertSee('Untuk Pembayaran Sewa Kos Sodentna')
            ->assertSee('Rp 1.500.000')->assertSee('Unduh PDF')->assertSee('Cetak')
            ->assertSee('Tanda tangan pengelola')->assertSee('data:image/png;base64,')
            ->assertDontSee('6281300000101');
        $data = ReceiptDocument::data($receipt);
        $pdfHtml = view('site.receipt-pdf', $data + ['pdfLogo' => null])->render();
        $this->assertStringContainsString('3 Desember 2026 sd 3 Januari 2027', $pdfHtml);
        $this->assertStringContainsString('Batam, 5 Januari 2027', $pdfHtml);
        $this->assertStringContainsString('data:image/png;base64,', $pdfHtml);
        $this->get(route('receipt.pdf', $receipt->token))->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload('Kuitansi-'.\App\Support\Finance\PdfDocument::filename($receipt->number).'.pdf');

        $payment->update(['paid_on' => '2027-01-04']);
        $this->get(route('receipt.show', $receipt->token))->assertSee('Batam, 4 Januari 2027')->assertSee('3 Desember 2026 sd 3 Januari 2027');
        $this->assertSame('2027-01-02', $bill->fresh()->period_end->toDateString());
        $this->assertSame('2027-01-06', $receipt->fresh()->issued_on->toDateString());

        $this->actingAs($owner);
        app(VoidPayment::class)->handle($payment, 'Koreksi pembayaran', $owner);
        $this->get(route('receipt.show', $receipt->token))->assertSee('KUITANSI INI TELAH DIBATALKAN')->assertSee('Koreksi pembayaran');
    }

    public function test_receipt_note_is_public_but_internal_note_and_financial_values_are_preserved(): void
    {
        [$p, $owner, $room] = $this->world();
        $p->update(['name' => 'Kos Sodentna', 'slug' => 'kartini-6', 'address' => 'Batam, Kepulauan Riau']);
        $inv = $this->invoice($this->rental($p, $room), 0, [
            'rent_amount' => 3000000, 'total_amount' => 3000000,
        ]);
        $this->actingAs($owner)->post(route('owner.billing.pay', $inv), [
            'paid_on' => Carbon::today('Asia/Jakarta')->toDateString(), 'method' => 'cash',
            'note' => 'Catatan internal rahasia', 'receipt_note' => 'Panjar Rp1 juta untuk Januari sd Februari 2027',
        ])->assertSessionHas('ok');
        $payment = Payment::sole();
        $receipt = $payment->receipt;
        $before = $payment->getAttributes();
        $beforeInvoice = $inv->fresh()->getAttributes();
        $this->get(route('owner.documents'))->assertOk()->assertSee('Ubah catatan kuitansi');
        $this->get(route('owner.billing', ['tab' => 'lunas']))->assertOk()->assertSee('Ubah catatan kuitansi');
        $this->get(route('receipt.show', $receipt->token))->assertOk()
            ->assertSee('Jl. Kartini VI No. A4, Sungai Harapan, Sekupang, Kota Batam')
            ->assertSee('Panjar Rp1 juta untuk Januari sd Februari 2027')
            ->assertDontSee('Catatan internal rahasia');
        $newNote = 'Panjar Rp1 juta untuk TMT 3 Januari sd 3 Februari 2027';
        $this->put(route('owner.documents.note', $payment), ['receipt_note' => $newNote])->assertSessionHas('ok');
        $this->assertSame($newNote, $receipt->fresh()->note);
        $this->assertSame($before, $payment->fresh()->getAttributes());
        $this->assertSame($beforeInvoice, $inv->fresh()->getAttributes());
        $this->assertSame($receipt->number, $receipt->fresh()->number);
        $this->assertSame($receipt->token, $receipt->fresh()->token);
        $this->put(route('owner.documents.note', $payment), ['receipt_note' => str_repeat('A', 201)])->assertSessionHasErrors('receipt_note');
        $html = view('site.receipt-pdf', ReceiptDocument::data($receipt->fresh()) + ['pdfLogo' => null])->render();
        $this->assertStringContainsString($newNote, $html);
        $this->assertStringNotContainsString('Catatan internal rahasia', $html);
        $this->get(route('receipt.pdf', $receipt->token))->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $outsider = User::create(['name' => 'Pemilik lain', 'phone' => '6281200000099', 'role' => 'owner', 'password' => 'rahasia123']);
        $other = Property::create(['name' => 'Kos lain', 'slug' => 'other-note-test', 'address' => 'Jl. Lain']);
        $outsider->properties()->attach($other->id);
        $this->actingAs($outsider)->put(route('owner.documents.note', $payment), ['receipt_note' => 'Tidak berhak'])->assertNotFound();
        $this->actingAs($owner)->put(route('owner.documents.note', $payment), ['receipt_note' => ''])->assertSessionHas('ok');
        $this->assertNull($receipt->fresh()->note);
        app(VoidPayment::class)->handle($payment, 'Koreksi', $owner);
        $this->put(route('owner.documents.note', $payment), ['receipt_note' => 'Dilarang'])->assertStatus(422);
    }

    public function test_first_month_and_daily_receipts_use_correct_tmt_and_deposit(): void
    {
        [$property, $owner, $room] = $this->world();
        $this->actingAs($owner);
        $monthly = $this->rental($property, $room, 'Uji Bulanan', '6281300000101', [
            'start_date' => '2028-01-31', 'billing_anchor_day' => 31,
        ]);
        $first = app(GenerateInvoices::class)->firstInvoice($monthly);
        $payment = app(RecordPayment::class)->handle($first, ['method' => 'transfer', 'paid_on' => '2028-01-31'], $owner);
        $data = ReceiptDocument::data($payment->receipt);
        $this->assertSame('31 Januari sd 29 Februari 2028', $data['receiptPeriod']);
        $this->assertSame('Dua Juta Rupiah', $data['receiptWords']);
        $this->get(route('receipt.show', $payment->receipt->token))->assertSee('Rp 500.000')->assertSee('Rp 2.000.000');
        $this->assertNull($first->fresh()->period_end);

        $daily = $this->rental($property, $room, 'Uji Harian', '6281300000102', [
            'mode' => 'daily', 'start_date' => '2028-02-28', 'end_date' => '2028-03-02', 'rate' => 150000,
        ]);
        $bill = app(GenerateInvoices::class)->firstInvoice($daily);
        $payment = app(RecordPayment::class)->handle($bill, ['method' => 'cash', 'paid_on' => '2028-02-28'], $owner);
        $this->assertSame('28 Februari sd 2 Maret 2028', ReceiptDocument::data($payment->receipt)['receiptPeriod']);
        $this->assertSame(450000, (int) $payment->amount);
        $this->get(route('receipt.show', $payment->receipt->token))->assertSee('Empat Ratus Lima Puluh Ribu Rupiah')->assertSee('28 Februari sd 2 Maret 2028');
    }

    public function test_billing_page_shows_states_and_generates_upcoming_invoices(): void
    {
        [$p, $owner, $room] = $this->world();
        $due = Carbon::today('Asia/Jakarta')->addDays(2);
        $this->rental($p, $room, 'Alma', '6281300000101', ['next_due_date' => $due->toDateString(), 'billing_anchor_day' => $due->day]);

        $this->actingAs($owner)->get(route('owner.billing'))
            ->assertOk()
            ->assertSee('Alma')
            ->assertSee('Dalam 1–3 hari')
            ->assertSee('Kirim Pengingat')
            ->assertSee('Catat Pembayaran')
            ->assertSee('Simpan Pembayaran');
        $this->assertDatabaseCount('invoices', 1);
    }

    public function test_manual_tenant_with_overdue_due_date_gets_an_overdue_invoice(): void
    {
        [$p, $owner, $room] = $this->world();
        $room->update(['status' => 'available']);

        $this->actingAs($owner)->post(route('owner.tenants.store'), [
            'name' => 'Ahmad', 'phone' => '081211112222', 'room_id' => $room->id, 'occupants' => 1, 'start_date' => '2026-08-01', 'rate' => 1500000, 'deposit_amount' => 500000,
            'next_due_date' => Carbon::today('Asia/Jakarta')->subDays(5)->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->get(route('owner.billing'))->assertSee('Terlambat')->assertSee('Kirim Pengingat Keterlambatan');
    }

    public function test_other_property_invoice_is_not_reachable(): void
    {
        [, $owner] = $this->world();
        $b = Property::create(['name' => 'Kos B', 'slug' => 'b']);
        $f = Floor::create(['property_id' => $b->id, 'name' => 'L1']);
        $t = RoomType::create(['property_id' => $b->id, 'name' => 'B', 'capacity' => 1, 'rate_one' => 1]);
        $room = Room::create(['property_id' => $b->id, 'floor_id' => $f->id, 'room_type_id' => $t->id, 'code' => '901', 'status' => 'occupied']);
        $other = $this->invoice($this->rental($b, $room, 'Orang Lain', '6281999999999'), 0);
        $this->actingAs($owner);

        $this->post(route('owner.billing.pay', $other), ['paid_on' => Carbon::today('Asia/Jakarta')->toDateString(), 'method' => 'cash'])->assertNotFound();
        $this->post(route('owner.billing.send', [$other, 'due']))->assertNotFound();
        $this->get(route('owner.billing', ['tab' => 'semua']))->assertDontSee('Orang Lain');
    }

    public function test_tenant_portal_shows_only_own_bills_and_receipts(): void
    {
        [$p, $owner, $room, $t] = $this->world();
        $mine = $this->rental($p, $room, 'Alma', '6281300000101');
        $room2 = Room::create(['property_id' => $p->id, 'floor_id' => $room->floor_id, 'room_type_id' => $t->id, 'code' => 'K-77', 'status' => 'occupied']);
        $theirs = $this->rental($p, $room2, 'Budi Santoso', '6281300000202');
        $user = User::create(['name' => 'Alma', 'phone' => '6281300000101', 'role' => 'tenant', 'password' => 'rahasia123']);
        $mine->tenant->update(['user_id' => $user->id]);

        $a = $this->invoice($mine, 3, ['number' => 'INV-MINE-0001']);
        $this->invoice($theirs, 3, ['number' => 'INV-THEIRS-0001']);
        $paid = $this->invoice($mine, -30, ['number' => 'INV-MINE-0002']);
        $this->actingAs($owner)->post(route('owner.billing.pay', $paid), ['paid_on' => Carbon::today('Asia/Jakarta')->toDateString(), 'method' => 'cash']);
        auth()->logout();

        $this->actingAs($user)->get('/penghuni/tagihan')->assertOk()->assertSee('INV-MINE-0001')->assertDontSee('INV-THEIRS-0001')->assertDontSee('Budi');
        $this->get('/penghuni/riwayat-pembayaran')->assertOk()->assertSee(Receipt::firstOrFail()->number);
        $this->get('/penghuni')->assertOk()->assertSee('Rp 1.500.000');
    }

    public function test_tenant_role_cannot_open_owner_billing(): void
    {
        $this->world();
        $u = User::create(['name' => 'T', 'phone' => '6281200000070', 'role' => 'tenant', 'password' => 'rahasia123']);
        $this->actingAs($u)->get(route('owner.billing'))->assertForbidden();
    }
}
