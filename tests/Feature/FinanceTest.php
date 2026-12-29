<?php

namespace Tests\Feature;

use App\Actions\RecordPayment;
use App\Models\Expense;
use App\Models\Checkout;
use App\Models\DepositSettlement;
use App\Models\Floor;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Receipt;
use App\Models\Rental;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Finance\Ledger;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class FinanceTest extends TestCase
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
        $owner = User::create(['name' => 'Pemilik', 'phone' => '6281200000100', 'role' => 'owner', 'password' => 'rahasia123']);
        $owner->properties()->attach($p->id);
        $f = Floor::create(['property_id' => $p->id, 'name' => 'Lantai 1']);
        $t = RoomType::create(['property_id' => $p->id, 'name' => 'Standar', 'capacity' => 2, 'rate_one' => 1500000, 'rate_two' => 2000000, 'deposit_amount' => 500000]);
        $room = Room::create(['property_id' => $p->id, 'floor_id' => $f->id, 'room_type_id' => $t->id, 'code' => '101', 'status' => 'occupied']);
        $tenant = Tenant::create(['property_id' => $p->id, 'name' => 'Alma Rikhafinata', 'phone' => '6281300000101', 'status' => 'active']);
        $rental = Rental::create(['property_id' => $p->id, 'tenant_id' => $tenant->id, 'room_id' => $room->id, 'mode' => 'monthly', 'occupants' => 1,
            'start_date' => '2026-08-05', 'rate' => 1500000, 'deposit_amount' => 500000, 'billing_anchor_day' => 5, 'status' => 'active']);

        return [$p, $owner, $rental];
    }

    private function inv(Rental $r, string $due, int $rent = 1500000, int $deposit = 0, string $kind = 'monthly'): Invoice
    {
        return Invoice::create(['property_id' => $r->property_id, 'rental_id' => $r->id, 'number' => 'INV-T-' . random_int(10000, 99999), 'kind' => $kind,
            'period_start' => $due, 'period_end' => Carbon::parse($due)->addMonth()->subDay()->toDateString(), 'due_date' => $due,
            'rent_amount' => $rent, 'deposit_amount' => $deposit, 'total_amount' => $rent + $deposit, 'status' => 'unpaid']);
    }

    private function pay(Invoice $i, string $on, User $by, string $method = 'transfer'): Payment
    {
        return app(RecordPayment::class)->handle($i, ['paid_on' => $on, 'method' => $method], $by);
    }

    private function november(Property $p): array
    {
        return Ledger::statement($p->id, Carbon::parse('2026-11-01', 'Asia/Jakarta'), Carbon::parse('2026-11-30', 'Asia/Jakarta'));
    }

    public function test_rent_and_deposit_are_kept_apart(): void
    {
        [$p, $owner, $r] = $this->world();
        $this->pay($this->inv($r, '2026-11-05', 1500000, 500000, 'first'), '2026-11-05', $owner);

        $st = $this->november($p);
        $this->assertSame([1500000, 500000, 2000000, 1500000, 2000000], [$st['totals']['rent'], $st['totals']['deposit'], $st['totals']['in'], $st['totals']['operating'], $st['closing']]);
        $this->assertSame(['rent', 'deposit'], $st['entries']->pluck('kind')->all());
    }

    public function test_expenses_and_running_balance_with_opening_balance(): void
    {
        [$p, $owner, $r] = $this->world();
        Settings::set($p->id, 'opening_balance', '1000000');
        Settings::set($p->id, 'opening_date', '2026-11-01');
        $this->pay($this->inv($r, '2026-11-05'), '2026-11-05', $owner);

        $this->actingAs($owner)->post(route('owner.expenses.store'), ['rid' => 'a1', 'spent_on' => '2026-11-06', 'category' => 'Kebersihan', 'amount' => 300000, 'method' => 'cash', 'description' => 'Kebersihan bulanan'])
            ->assertSessionHasNoErrors();

        $st = $this->november($p);
        $this->assertSame([1000000, 2200000], [$st['opening'], $st['closing']]);
        $this->assertSame([2500000, 2200000], $st['entries']->pluck('balance')->all());
        $this->assertSame([300000, 1200000], [$st['totals']['expense'], $st['totals']['operating']]);
    }

    public function test_history_before_the_opening_date_is_not_counted_twice(): void
    {
        [$p, $owner, $r] = $this->world();
        $this->pay($this->inv($r, '2026-10-05'), '2026-10-20', $owner);
        $this->pay($this->inv($r, '2026-11-05'), '2026-11-03', $owner);
        Settings::set($p->id, 'opening_balance', '500000');
        Settings::set($p->id, 'opening_date', '2026-11-01');

        $st = $this->november($p);
        $this->assertSame([500000, 2000000], [$st['opening'], $st['closing']]); // October payment is already inside the opening balance
        $this->assertCount(1, $st['entries']);
    }

    public function test_the_same_expense_form_cannot_post_twice(): void
    {
        [, $owner] = $this->world();
        $this->actingAs($owner);
        $payload = ['rid' => 'dbl-1', 'spent_on' => '2026-11-06', 'category' => 'Internet', 'amount' => 350000, 'method' => 'transfer'];

        $this->post(route('owner.expenses.store'), $payload)->assertSessionHasNoErrors();
        $this->post(route('owner.expenses.store'), $payload)->assertSessionHas('ok', fn ($m) => str_contains($m, 'sudah tercatat'));
        $this->assertSame(1, Expense::count());
    }

    public function test_expense_validation_and_cancellation(): void
    {
        [$p, $owner] = $this->world();
        $this->actingAs($owner);
        $ok = ['spent_on' => '2026-11-06', 'category' => 'Perlengkapan', 'amount' => 250000, 'method' => 'cash', 'description' => 'Lampu'];

        $this->post(route('owner.expenses.store'), ['category' => 'Bukan kategori'] + $ok)->assertSessionHasErrors('category');
        $this->post(route('owner.expenses.store'), ['spent_on' => '2026-11-25'] + $ok)->assertSessionHasErrors('spent_on');
        $this->post(route('owner.expenses.store'), ['amount' => 0] + $ok)->assertSessionHasErrors('amount');
        $this->assertSame(0, Expense::count());

        $this->post(route('owner.expenses.store'), $ok);
        $e = Expense::firstOrFail();
        $this->post(route('owner.expenses.void', $e), [])->assertSessionHasErrors('reason');
        $this->post(route('owner.expenses.void', $e), ['reason' => 'Salah catat'])->assertSessionHas('ok');

        $st = $this->november($p);
        $this->assertSame(0, $st['totals']['expense']);                       // not counted
        $this->assertTrue($st['entries']->first()['void']);                   // but kept for audit
        $this->post(route('owner.expenses.void', $e), ['reason' => 'lagi'])->assertSessionHas('err');
    }

    public function test_expense_photo_is_stored_privately_for_the_owner_only(): void
    {
        Storage::fake();
        [, $owner] = $this->world();

        $this->actingAs($owner)->post(route('owner.expenses.store'), ['spent_on' => '2026-11-06', 'category' => 'Perlengkapan', 'amount' => 100000, 'method' => 'cash',
            'photo' => UploadedFile::fake()->create('struk.pdf', 50, 'application/pdf')])->assertSessionHasNoErrors();

        $e = Expense::firstOrFail();
        Storage::assertExists($e->receipt_path);
        $this->get(route('owner.expenses.file', $e))->assertOk();
        auth()->logout();
        $this->get(route('owner.expenses.file', $e))->assertRedirect(route('login'));
    }

    public function test_cancelling_a_payment_reopens_the_invoice_and_keeps_the_audit_trail(): void
    {
        [$p, $owner, $r] = $this->world();
        $inv = $this->inv($r, '2026-11-05');
        $this->actingAs($owner);

        $this->post(route('owner.billing.pay', $inv), ['paid_on' => '2026-11-05', 'method' => 'cash']);
        $first = Payment::firstOrFail();
        $token = Receipt::firstOrFail()->token;

        $this->post(route('owner.payments.void', $first), [])->assertSessionHasErrors('reason');
        $this->post(route('owner.payments.void', $first), ['reason' => 'Salah nominal'])->assertSessionHas('ok');
        $this->post(route('owner.payments.void', $first), ['reason' => 'lagi'])->assertSessionHas('err');

        $this->assertSame('unpaid', $inv->fresh()->status);
        $this->assertNotNull($first->fresh()->voided_at);
        $this->assertSame(0, $this->november($p)['totals']['rent']);
        auth()->logout();
        $this->get('/kuitansi/' . $token)->assertOk()->assertSee('DIBATALKAN');

        $this->actingAs($owner)->post(route('owner.billing.pay', $inv), ['paid_on' => '2026-11-06', 'method' => 'transfer'])->assertSessionHasNoErrors();
        $this->assertSame(2, Payment::count());
        $this->assertSame(2, Receipt::count());
        $this->assertSame(1500000, $this->november($p)['totals']['rent']);                 // counted once
        $this->assertNotSame($first->id, $inv->fresh()->payment->id);                      // the live payment is the new one
    }

    public function test_report_page_and_excel_export_match_the_ledger(): void
    {
        [$p, $owner, $r] = $this->world();
        $this->pay($this->inv($r, '2026-11-05', 1500000, 500000, 'first'), '2026-11-05', $owner);
        Expense::create(['property_id' => $p->id, 'spent_on' => '2026-11-06', 'category' => 'Kebersihan', 'amount' => 300000, 'method' => 'cash', 'description' => 'Kebersihan']);
        $this->actingAs($owner);

        $this->get(route('owner.reports', ['bulan' => '2026-11']))->assertOk()->assertSee('Ringkasan Cashflow')->assertSee('Rp 2.000.000')->assertSee('Rp 1.700.000');
        $this->get(route('owner.reports.print', ['bulan' => '2026-11']))->assertOk()->assertSee('Laporan Cashflow');
        $pdf = $this->get(route('owner.reports.print', ['bulan' => '2026-11', 'unduh' => 1]))
            ->assertOk()->assertDownload('Laporan-Cashflow-2026-11-01_sampai_2026-11-30.pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());


        if (! class_exists(ZipArchive::class)) $this->markTestSkipped('Ekstensi zip PHP tidak aktif.');
        $res = $this->get(route('owner.reports.excel', ['bulan' => '2026-11']))->assertOk();
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($res->baseResponse->getFile()->getPathname()));
        $summary = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertFalse($zip->getFromName('xl/worksheets/sheet2.xml'));
        $this->assertStringContainsString('Uang masuk (sewa + deposit)', $summary);
        $this->assertStringContainsString('<c r="B6" s="3"><v>2000000</v></c>', $summary);
        $this->assertStringContainsString('<c r="B7" s="3"><v>-300000</v></c>', $summary);
        $this->assertStringContainsString('<c r="B8" s="3"><v>1700000</v></c></row></sheetData></worksheet>', $summary);
        $this->assertStringNotContainsString('Total uang keluar', $summary);
        $this->assertStringNotContainsString('Rincian uang keluar', $summary);
        $this->assertStringNotContainsString('Alma Rikhafinata', $summary);
        $zip->close();
    }

    public function test_documents_page_lists_receipts_and_searches(): void
    {
        [, $owner, $r] = $this->world();
        $pay = $this->pay($this->inv($r, '2026-11-05'), '2026-11-05', $owner);
        $this->actingAs($owner);

        $this->get(route('owner.documents'))->assertOk()->assertSee($pay->receipt->number)->assertSee('Alma Rikhafinata')->assertSee('Kirim via WhatsApp');
        $this->get(route('owner.documents', ['q' => 'Alma']))->assertSee($pay->receipt->number);
        $this->get(route('owner.documents', ['q' => 'tidak-ada']))->assertSee('Belum ada kuitansi');
    }

    public function test_dashboard_uses_real_numbers(): void
    {
        [$p, $owner, $r] = $this->world();
        $late = $this->inv($r, '2026-11-17');
        $upcoming = $this->inv($r, '2026-11-22');
        $this->pay($this->inv($r, '2026-11-05'), '2026-11-05', $owner);

        $this->actingAs($owner)->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSee('Tagihan yang perlu perhatian')
            ->assertSee('Alma Rikhafinata')
            ->assertSee('Terlambat')
            ->assertSee('Dalam 1–3 hari')
            ->assertSee('#tagihan-'.$late->id)
            ->assertSee('#tagihan-'.$upcoming->id)
            ->assertSee('Rp 1.500.000');
    }

    public function test_period_tabs_and_search(): void
    {
        [$p, $owner, $r] = $this->world();
        $this->pay($this->inv($r, '2026-11-05'), '2026-11-05', $owner);
        Expense::create(['property_id' => $p->id, 'spent_on' => '2026-11-06', 'category' => 'Kebersihan', 'amount' => 300000, 'method' => 'cash', 'description' => 'Sapu dan pel']);
        $this->actingAs($owner);

        $this->get(route('owner.finance', ['tahun' => 2026]))->assertOk()->assertSee('01/01/2026 – 31/12/2026');
        $this->get(route('owner.finance', ['bulan' => '2026-13']))->assertOk()->assertSee('01/11/2026 – 20/11/2026'); // invalid legacy month falls back to this month through today
        $this->get(route('owner.finance', ['tab' => 'keluar']))->assertSee('Sapu dan pel')->assertDontSee('Sewa — Alma');
        $this->get(route('owner.finance', ['tab' => 'masuk']))->assertSee('Sewa — Alma')->assertDontSee('Sapu dan pel');
        $this->get(route('owner.finance', ['q' => 'sapu']))->assertSee('Sapu dan pel')->assertDontSee('Sewa — Alma');
    }

    public function test_custom_range_across_years_uses_actual_cash_dates_and_one_summary_sheet(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-01-20 10:00:00', 'Asia/Jakarta'));
        [$p, $owner, $r] = $this->world();

        $this->pay($this->inv($r, '2026-11-05'), '2026-12-28', $owner);
        $this->pay($this->inv($r, '2026-12-05', 1500000, 500000, 'first'), '2026-12-29', $owner);
        $this->pay($this->inv($r, '2027-01-05', 1500000), '2027-01-03', $owner);
        $this->pay($this->inv($r, '2027-02-05', 1500000), '2027-01-04', $owner);

        foreach ([
            ['2026-12-28', 'Internet', 100000, 'Di luar sebelum', null],
            ['2026-12-29', 'Perlengkapan', 45000, 'Lampu', null],
            ['2027-01-01', 'Perlengkapan', 55000, 'Kran', null],
            ['2027-01-03', 'Kebersihan', 200000, 'Bersih', null],
            ['2027-01-03', 'Perlengkapan', 999999, 'Batal', now()],
            ['2027-01-04', 'Lainnya', 900000, 'Di luar sesudah', null],
        ] as [$date, $category, $amount, $desc, $voided]) {
            Expense::create(['property_id' => $p->id, 'spent_on' => $date, 'category' => $category, 'amount' => $amount,
                'method' => 'cash', 'description' => $desc, 'voided_at' => $voided]);
        }
        $checkout = Checkout::create(['property_id' => $p->id, 'rental_id' => $r->id, 'planned_end' => '2027-01-03', 'status' => 'done']);
        DepositSettlement::create(['property_id' => $p->id, 'rental_id' => $r->id, 'checkout_id' => $checkout->id,
            'deposit_amount' => 500000, 'deducted' => 50000, 'refund' => 450000, 'method' => 'cash',
            'settled_on' => '2027-01-03', 'token' => str_repeat('a', 40)]);

        $q = ['dari' => '2026-12-29', 'sampai' => '2027-01-03'];
        $this->actingAs($owner);
        $this->get(route('owner.finance', $q))->assertOk()
            ->assertSee('29/12/2026 – 03/01/2027')->assertSee('Rp 3.500.000')
            ->assertSee('Rp 750.000')->assertSee('Rp 4.150.000')
            ->assertSee('name="dari" value="2026-12-29"', false)
            ->assertSee('name="sampai" value="2027-01-03"', false)
            ->assertDontSee('Di luar sebelum')->assertDontSee('Di luar sesudah');
        $this->get(route('owner.finance', $q + ['tab' => 'keluar', 'q' => 'Kran']))
            ->assertOk()->assertSee('Kran')->assertDontSee('Sewa — Alma')
            ->assertSee('dari=2026-12-29&amp;sampai=2027-01-03', false);
        $this->get(route('owner.reports', $q))->assertOk()->assertSee('Logistik / perlengkapan')
            ->assertSee('Rp 100.000')->assertSee('Rp 450.000')->assertSee('Rp 4.150.000')
            ->assertSee('dari=2026-12-29&amp;sampai=2027-01-03', false);
        $this->get(route('owner.reports.print', $q))->assertOk()->assertSee('29/12/2026 – 03/01/2027');

        $response = $this->get(route('owner.reports.excel', $q))
            ->assertOk()->assertDownload('Cashflow-2026-12-29_sampai_2027-01-03.xlsx');
        $zip = new ZipArchive();
        $path = $response->baseResponse->getFile()->getPathname();
        $this->assertTrue($zip->open($path) === true);
        $summary = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertFalse($zip->getFromName('xl/worksheets/sheet2.xml'));
        $this->assertStringContainsString('sheet name="Cashflow"', $zip->getFromName('xl/workbook.xml'));
        foreach (['B5' => 1400000, 'B6' => 3500000, 'B7' => -200000, 'B8' => -100000, 'B9' => -450000, 'B10' => 4150000] as $cell => $amount) {
            $this->assertStringContainsString('<c r="'.$cell.'" s="3"><v>'.$amount.'</v></c>', $summary);
        }
        foreach (['Logistik / perlengkapan', 'Pengembalian deposit', '<v>-100000</v>', '<v>-450000</v>'] as $value) {
            $this->assertStringContainsString($value, $summary);
        }
        foreach (['Lampu', 'Kran', 'Alma Rikhafinata', 'Potongan deposit', '999999', '900000'] as $value) {
            $this->assertStringNotContainsString($value, $summary);
        }
        $zip->close();
        @unlink($path);
    }

    public function test_invalid_date_range_is_rejected_and_same_day_is_allowed(): void
    {
        [, $owner] = $this->world();
        $this->actingAs($owner);
        foreach ([
            ['dari' => '2026-11-09', 'sampai' => '2026-11-01'],
            ['dari' => '2026-02-30', 'sampai' => '2026-11-20'],
            ['dari' => '2026-11-09'],
        ] as $q) {
            $this->get(route('owner.reports.excel', $q))->assertRedirect(route('owner.reports'))->assertSessionHasErrors();
            $this->get(route('owner.finance', $q))->assertRedirect(route('owner.finance'))->assertSessionHasErrors();
        }
        $this->get(route('owner.reports', ['dari' => '2026-11-09', 'sampai' => '2026-11-09']))
            ->assertOk()->assertSee('09/11/2026 – 09/11/2026');
    }

    public function test_ranges_before_the_recorded_opening_balance_are_explained(): void
    {
        [$p, $owner] = $this->world();
        Settings::set($p->id, 'opening_balance', '2500000');
        Settings::set($p->id, 'opening_date', '2026-11-10');
        $this->actingAs($owner);
        $q = ['dari' => '2026-11-01', 'sampai' => '2026-11-09'];
        $this->get(route('owner.finance', $q))->assertOk()->assertSee('Saldo belum tersedia')->assertSee('Belum tersedia');
        $this->get(route('owner.reports', $q))->assertOk()->assertSee('Saldo belum tersedia')->assertDontSee('Rp 2.500.000');
        $this->get(route('owner.reports', ['dari' => '2026-11-01', 'sampai' => '2026-11-20']))
            ->assertOk()->assertSee('Perhitungan dimulai dari saldo awal')->assertSee('Rp 2.500.000');
    }

    public function test_finance_is_isolated_per_property_and_locked_for_tenants(): void
    {
        [, $owner] = $this->world();
        $b = Property::create(['name' => 'Kos B', 'slug' => 'b']);
        $other = Expense::create(['property_id' => $b->id, 'spent_on' => '2026-11-06', 'category' => 'Lainnya', 'amount' => 99000, 'method' => 'cash', 'description' => 'Rahasia Kos B']);

        $this->actingAs($owner)->get(route('owner.finance'))->assertOk()->assertDontSee('Rahasia Kos B');
        $this->post(route('owner.expenses.void', $other), ['reason' => 'x'])->assertNotFound();

        auth()->logout();
        $t = User::create(['name' => 'T', 'phone' => '6281200000110', 'role' => 'tenant', 'password' => 'rahasia123']);
        $this->actingAs($t);
        foreach (['owner.finance', 'owner.reports', 'owner.documents', 'owner.dashboard'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
    }

    public function test_correct_first_payment_then_collect_deposit_next_month(): void
    {
        [$p, $owner, $r] = $this->world();
        $bill = $this->inv($r, '2026-11-05', 1500000, 500000, 'first');
        $wrong = $this->pay($bill, '2026-11-05', $owner);
        $r->update(['deposit_amount' => 100000]); // owner mistakenly edits contract
        $this->actingAs($owner)->put(route('owner.payments.update', $wrong), [
            'paid_on' => '2026-11-05', 'method' => 'transfer', 'rent_amount' => 1500000,
            'deposit_amount' => 100000, 'reason' => 'Hanya menerima 1,6 juta', 'deposit_due_date' => '2026-12-01',
        ])->assertSessionHas('ok');
        $bill = $bill->fresh();
        $correct = $bill->payments()->sole();
        $this->assertNotNull($wrong->fresh()->voided_at);
        $this->assertSame($wrong->id, $correct->replaces_payment_id);
        $this->assertNotSame($wrong->receipt->number, $correct->receipt->number);
        $this->assertSame(1600000, (int) $correct->amount);
        $this->assertSame(2000000, (int) $bill->total_amount);
        $this->assertSame(500000, (int) $r->fresh()->deposit_amount);
        $this->assertSame('unpaid', $bill->status);
        $this->assertSame(400000, $bill->remaining());
        $this->assertSame('2026-12-01', $bill->effectiveDue()->toDateString());
        $this->assertSame(1600000, $this->november($p)['totals']['in']);
        $this->assertSame(100000, Ledger::depositHeld($p->id, Carbon::parse('2026-11-30')));
        $this->get(route('owner.billing', ['tab'=>'semua']))->assertOk()->assertSee('Dibayar sebagian')->assertSee('Rp 400.000');
        $this->get($wrong->receipt->url())->assertOk()->assertSee('DIBATALKAN', false);
        $this->get($correct->receipt->url())->assertOk()->assertSee('1.600.000');
        $this->assertStringContainsString('1.600.000', \App\Support\Whatsapp\Messages::receipt($correct->receipt, $bill, $p->name));
        $this->assertStringContainsString('400.000', \App\Support\Whatsapp\Messages::invoice('reminder', $bill, $p->name));

        Carbon::setTestNow(Carbon::parse('2026-12-01 10:00:00', 'Asia/Jakarta'));
        $payload = ['paid_on'=>'2026-12-01','method'=>'transfer','rent_amount'=>0,'deposit_amount'=>400000,'expected_rent'=>0,'expected_deposit'=>400000];
        $this->post(route('owner.billing.pay', $bill), $payload)->assertSessionHas('ok');
        $this->post(route('owner.billing.pay', $bill), $payload)->assertSessionHasErrors();
        $this->assertSame('paid', $bill->fresh()->status);
        $this->assertCount(2, $bill->payments()->get());
        $dec = Ledger::statement($p->id, Carbon::parse('2026-12-01'), Carbon::parse('2026-12-31'));
        $this->assertSame(400000, $dec['totals']['deposit']);
        $this->assertSame(0, $dec['totals']['rent']);
        $this->assertSame(500000, Ledger::depositHeld($p->id, Carbon::parse('2026-12-31')));
    }

    public function test_handover_repairs_existing_successor_without_moving_cash_or_old_receipt(): void
    {
        [$p, $owner, $old] = $this->world();
        $paid = $this->pay($this->inv($old, '2026-11-05', 1500000, 500000, 'first'), '2026-11-05', $owner);
        $old->update(['status'=>'ended','end_date'=>'2026-11-20','next_due_date'=>'2026-12-05']);
        $draft = Checkout::create(['property_id'=>$p->id,'rental_id'=>$old->id,'status'=>'draft','planned_end'=>'2026-11-20','started_by'=>$owner->id]);
        $newTenant = Tenant::create(['property_id'=>$p->id,'name'=>'Pengganti','phone'=>'6281300000120','status'=>'active']);
        $new = Rental::create(['property_id'=>$p->id,'tenant_id'=>$newTenant->id,'room_id'=>$old->room_id,
            'mode'=>'monthly','occupants'=>1,'rate'=>1500000,'deposit_amount'=>500000,'start_date'=>'2026-11-20',
            'billing_anchor_day'=>20,'next_due_date'=>'2026-12-20','status'=>'active']);
        $wrong = $this->inv($new, '2026-12-05', 1500000, 500000, 'first');
        $this->actingAs($owner)->get(route('owner.rentals.handover.form', $old))->assertOk()->assertSee('Pengganti');
        $data = ['successor_id'=>$new->id,'handed_over_on'=>'2026-11-20','next_due_date'=>'2026-12-05','confirm'=>1];
        $this->post(route('owner.rentals.handover', $old), $data)->assertSessionHas('ok');
        $this->post(route('owner.rentals.handover', $old), $data)->assertSessionHasErrors();
        $this->assertSame('void', $wrong->fresh()->status);
        $this->assertSame('handover', $draft->fresh()->status);
        $this->assertSame('2026-11-20', $new->fresh()->start_date->toDateString());
        $this->assertSame(5, (int) $new->fresh()->billing_anchor_day);
        $this->assertSame('2026-12-05', $new->fresh()->next_due_date->toDateString());
        $this->assertSame($old->id, $paid->fresh()->invoice->rental_id);
        $this->assertSame(0, \App\Support\Finance\DepositBalance::received($old->fresh()));
        $this->assertSame(500000, \App\Support\Finance\DepositBalance::received($new->fresh()));
        $this->assertSame(500000, Ledger::depositHeld($p->id, Carbon::parse('2026-11-19')));
        $this->assertSame(500000, Ledger::depositHeld($p->id, Carbon::parse('2026-11-30')));
        $this->assertSame(2000000, $this->november($p)['totals']['in']);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('deposit_settlements', 0);
        $this->get(route('owner.deposits', ['tab'=>'selesai']))->assertOk()->assertSee('Dialihkan ke Pengganti');
        $this->get(route('owner.tenants.show', $newTenant))->assertOk()->assertSee('Sewa diteruskan dari');
        Carbon::setTestNow(Carbon::parse('2026-12-02 10:00:00', 'Asia/Jakarta'));
        app(\App\Actions\GenerateInvoices::class)->run($p->id);
        $valid = $new->invoices()->where('status','unpaid')->sole();
        $this->assertSame(1500000, (int) $valid->total_amount);
        $this->assertSame('2026-12-05', $valid->due_date->toDateString());
    }

    public function test_partial_payment_stale_form_cannot_double_record(): void
    {
        [$p, $owner, $r] = $this->world();
        $bill = $this->inv($r, '2026-11-05', 1500000, 500000, 'first');
        $payload = ['paid_on'=>'2026-11-05','method'=>'cash','rent_amount'=>500000,'deposit_amount'=>100000,
            'expected_rent'=>1500000,'expected_deposit'=>500000];
        $this->actingAs($owner)->post(route('owner.billing.pay', $bill), $payload)->assertSessionHas('ok');
        $this->post(route('owner.billing.pay', $bill), $payload)->assertSessionHasErrors();
        $this->assertSame(1400000, $bill->fresh()->remaining());
        $this->assertDatabaseCount('payments', 1);
        $this->post(route('owner.billing.void', $bill), ['reason'=>'test'])->assertSessionHas('err');
        $this->assertSame('unpaid', $bill->fresh()->status);
    }

    public function test_legacy_deposit_can_be_handed_over_without_a_cash_entry(): void
    {
        [$p, $owner, $old] = $this->world();
        $this->actingAs($owner)->post(route('owner.rentals.handover', $old), [
            'name'=>'Pengganti baru','phone'=>'081300000123','handed_over_on'=>'2026-11-20',
            'next_due_date'=>'2026-12-05','confirm'=>1,
        ])->assertSessionHas('ok');
        $handover = \App\Models\RentalHandover::sole();
        $new = $handover->successor;
        $this->assertSame(500000, (int) $handover->deposit_amount);
        $this->assertSame(0, \App\Support\Finance\DepositBalance::received($old->fresh()));
        $this->assertSame(500000, \App\Support\Finance\DepositBalance::received($new));
        $this->assertSame(500000, Ledger::depositHeld($p->id, Carbon::parse('2026-11-19')));
        $this->assertSame(500000, Ledger::depositHeld($p->id, Carbon::parse('2026-11-30')));
        $this->assertDatabaseCount('payments', 0);
        $this->post(route('owner.checkout.start', $old->tenant_id), ['rental_id'=>$old->id])->assertSessionHas('err');
        $this->assertDatabaseCount('checkouts', 0);
    }
}
