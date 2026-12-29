<?php

namespace App\Support\Whatsapp;

use App\Models\Invoice;
use App\Models\MessageLog;
use App\Models\Payment;
use App\Models\Property;
use App\Support\BillingSchedule;
use App\Support\InvoiceState;
use App\Support\Owner\Billing;
use App\Support\Settings;
use Carbon\Carbon;

/**
 * Automatic WhatsApp messages (reminder H-3, due, overdue, receipt).
 * Safety rules: off by default; one message per invoice+stage; an owner's manual click counts as "sent";
 * no automatic retry after an API attempt; only 08:00-20:00; overdue notice only in the first 3 days late.
 */
class AutoMessenger
{
    public const OVERDUE_WINDOW_DAYS = 3;
    public const RECEIPT_LOOKBACK_DAYS = 3;
    public const STAGES = [
        'reminder' => 'Pengingat H-3',
        'due' => 'Tagihan jatuh tempo',
        'overdue' => 'Pengingat keterlambatan',
        'receipt' => 'Kuitansi pembayaran',
    ];
    public function __construct(private BotSender $sender)
    {
    }

    public static function automaticAllowed(int $propertyId): bool
    {
        return Settings::bool($propertyId, 'wa_automatic_allowed', true);
    }

    public static function enabled(int $propertyId): bool
    {
        return self::automaticAllowed($propertyId) && Settings::bool($propertyId, 'wa_auto') && BotSender::configured();
    }

    public static function stages(int $propertyId): array
    {
        return Settings::json($propertyId, 'wa_stages', ['reminder', 'due', 'receipt']);
    }

    public static function inWindow(?Carbon $now = null): bool
    {
        $h = (int) ($now ?? Carbon::now())->copy()->timezone(BillingSchedule::TZ)->format('G');

        return $h >= (int) config('whatsapp.window.start', 8) && $h < (int) config('whatsapp.window.end', 20);
    }

    /** @return array{sent:int,failed:int} */
    public function run(bool $ignoreWindow = false, ?int $propertyId = null): array
    {
        $sent = $failed = 0;
        if (! $ignoreWindow && ! self::inWindow()) return compact('sent', 'failed');

        $budget = (int) config('whatsapp.max_per_run', 10);
        $props = Property::where('is_active', true)->when($propertyId, fn ($q) => $q->whereKey($propertyId))->get();

        foreach ($props as $p) {
            if (! self::enabled($p->id)) continue;

            // Keep H-3 reminders independent of which daily task ran first.
            if (in_array('reminder', self::stages($p->id), true)) {
                app(\App\Actions\GenerateInvoices::class)->run($p->id);
            }
            foreach ($this->candidates($p->id) as [$invoice, $kind, $payment]) {
                if ($budget <= 0 || ! BotGuard::ready()) break 2;

                $ok = $this->deliver($invoice, $kind, $payment);
                if ($ok === null) continue;

                $budget--;
                $ok ? $sent++ : $failed++;
                if (! BotGuard::ready()) break 2;
                $gap = (array) config('whatsapp.gap_seconds', [0, 0]);
                if (($gap[1] ?? 0) > 0) usleep(random_int((int) $gap[0], (int) $gap[1]) * 1_000_000);
            }
        }

        return compact('sent', 'failed');
    }

    /** Right after a payment is recorded. Returns true=sent, false=failed, null=not applicable. */
    public function receiptFor(Payment $payment): ?bool
    {
        $pid = (int) $payment->property_id;
        if (! self::enabled($pid) || ! in_array('receipt', self::stages($pid), true) || ! self::inWindow()) return null;

        $invoice = Invoice::withoutGlobalScopes()->find($payment->invoice_id);

        return $invoice && !$payment->replaces_payment_id ? $this->deliver($invoice, 'receipt', $payment) : null;
    }

    private function candidates(int $pid): array
    {
        $stages = self::stages($pid);
        $today = Carbon::today(BillingSchedule::TZ);
        $out = [];

        Invoice::withoutGlobalScopes()->where('property_id', $pid)->where('status', 'unpaid')->whereDoesntHave('pendingProof')->with(['pendingProof', 'payments'])->orderBy('due_date')->get()
            ->each(function (Invoice $i) use ($stages, $today, &$out) {
                $kind = InvoiceState::of($i, $today)['action'];
                if (! $kind || ! in_array($kind, $stages, true)) return;
                if ($kind === 'overdue') {
                    $late = (int) Carbon::parse($i->effectiveDue()->toDateString(), BillingSchedule::TZ)->diffInDays($today, false);
                    if ($late > self::OVERDUE_WINDOW_DAYS) return; // never blast old arrears the moment the bot is switched on
                }
                $out[] = [$i, $kind, null];
            });

        if (in_array('receipt', $stages, true)) {
            $since = max(
                Carbon::now()->subDays(self::RECEIPT_LOOKBACK_DAYS),
                ($s = Settings::get($pid, 'wa_auto_since')) ? Carbon::parse($s) : Carbon::now()->subDays(self::RECEIPT_LOOKBACK_DAYS)
            );
            Payment::withoutGlobalScopes()->where('property_id', $pid)->where('created_at', '>=', $since)
                ->whereNull('voided_at')->whereNull('replaces_payment_id')->with('invoice')->get()->each(function (Payment $p) use (&$out) {
                    if ($p->invoice) $out[] = [$p->invoice, 'receipt', $p];
                });
        }

        return $out;
    }

    /** @return bool|null true=sent, false=failed, null=skipped */
    private function deliver(Invoice $invoice, string $kind, ?Payment $payment = null): ?bool
    {
        if (! BotGuard::ready() || ! self::enabled((int) $invoice->property_id)) return null;
        $invoice->load(['rental' => fn ($q) => $q->withoutGlobalScopes()->with(['tenant' => fn ($t) => $t->withoutGlobalScopes(), 'room' => fn ($r) => $r->withoutGlobalScopes()])]);
        $property = Property::find($invoice->property_id);
        $tenant = $invoice->rental->tenant;
        $phone = Billing::phone((string) $tenant->phone);
        if (strlen($phone) < 10) return null;

        if ($kind === 'receipt') {
            $payment = $payment ? Payment::withoutGlobalScopes()->with('receipt')->where('invoice_id', $invoice->id)->whereNull('voided_at')->find($payment->id) : null;
            if (! $payment?->receipt) return null;
            $payment->receipt->setRelation('payment', $payment);
            $body = Messages::receipt($payment->receipt, $invoice, $property->name);
        } else {
            $body = Messages::invoice($kind, $invoice, $property->name);
        }

        $log = \Illuminate\Support\Facades\DB::transaction(function () use ($invoice, $kind, $tenant, $phone, $body, $payment) {
            if (! self::enabled((int) $invoice->property_id)) return null;
            $current = Invoice::withoutGlobalScopes()->lockForUpdate()->find($invoice->id);
            if (!$current) return null;
            if ($kind === 'receipt') {
                if (!$payment || !Payment::withoutGlobalScopes()->whereKey($payment->id)->whereNull('voided_at')->whereNull('replaces_payment_id')->exists()) return null;
            } elseif ($current->status !== 'unpaid' || InvoiceState::of($current)['action'] !== $kind) {
                return null;
            }
            $stage = $kind === 'receipt' ? null : $current->effectiveDue()->toDateString();
            if ($kind !== 'receipt' && ($stage !== $invoice->effectiveDue()->toDateString() || $current->remaining() !== $invoice->remaining())) return null;
            $logs = MessageLog::withoutGlobalScopes()->where('invoice_id', $invoice->id)->where('kind', $kind)->get()
                ->filter(function ($log) use ($kind, $payment, $stage, $current) {
                    if ($kind === 'receipt') {
                        return $log->payment_id ? (int) $log->payment_id === (int) $payment->id
                            : str_contains($log->body, $payment->receipt->token) || str_contains($log->body, $payment->receipt->number);
                    }
                    return $log->stage_date ? $log->stage_date === $stage : $current->due_date->toDateString() === $stage;
                });
            if ($logs->contains(fn ($l) => in_array($l->status, ['sent','opened','sending','uncertain','failed'], true))) return null;
            return MessageLog::withoutGlobalScopes()->create([
                'property_id' => $invoice->property_id, 'tenant_id' => $tenant->id, 'invoice_id' => $invoice->id, 'kind' => $kind, 'channel' => 'whatsapp_bot',
                'payment_id' => $payment?->id, 'stage_date' => $stage, 'status' => 'sending', 'to_phone' => $phone, 'body' => $body,
            ]);
        });
        if (!$log) return null;
        if (! self::enabled((int) $invoice->property_id)) {
            $log->update(['status' => 'skipped']);
            return null;
        }
        $res = $this->sender->send($phone, $body);
        if ($res->deferred) {
            // No HTTP request took place: leave this stage eligible next run, without a false failure log.
            $log->delete();
            return null;
        }
        $log->update(['status' => $res->status(), 'error' => $res->error]);

        return $res->ok;
    }
    public function credentialsFor(int $propertyId, int $tenantId, string $phone, string $message): ?bool
    {
        if (! self::automaticAllowed($propertyId) || ! BotSender::configured() || ! BotGuard::ready()) {
            return null;
        }

        $normalized = Billing::phone($phone);
        if (strlen($normalized) < 10) {
            return null;
        }

        $res = $this->sender->send($normalized, $message);

        if ($res->deferred) return null;

        MessageLog::withoutGlobalScopes()->create([
            'property_id' => $propertyId,
            'tenant_id' => $tenantId,
            'invoice_id' => null,
            'kind' => 'credentials',
            'channel' => 'whatsapp_bot',
            'status' => $res->status(),
            'to_phone' => $normalized,
            'body' => '[Kredensial akun penghuni — disembunyikan demi keamanan]',
            'error' => $res->error,
        ]);

        return $res->ok;
    }
}

