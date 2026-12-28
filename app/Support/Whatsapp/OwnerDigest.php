<?php

namespace App\Support\Whatsapp;

use App\Models\MessageLog;
use App\Models\Property;
use App\Models\RentalApplication;
use App\Models\TransferProof;
use App\Models\WaitingListEntry;
use Illuminate\Support\Str;
use App\Support\Owner\Billing;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Throwable;

class OwnerDigest
{
    private const SOURCES = [
        'proof' => [TransferProof::class, 'pending', 'bukti transfer', 'owner.billing', ['tab' => 'verifikasi']],
        'application' => [RentalApplication::class, 'pending', 'pengajuan sewa', 'owner.applications', []],
    ];

    public static function requested(int $pid): bool
    {
        return Settings::bool($pid, 'wa_owner_alerts', (bool) config('sodentna.owner_alerts'));
    }

    public static function enabled(int $pid): bool
    {
        return AutoMessenger::automaticAllowed($pid) && self::requested($pid) && self::configured($pid);
    }

    public static function configured(int $pid): bool
    {
        return $pid > 0 && $pid === (int) config('sodentna.property_id')
            && BotSender::configured()
            && preg_match('/^628[0-9]{7,12}$/D', Billing::phone((string) config('sodentna.owner_phone')));
    }

    public static function queue(Model $source): void
    {
        $pid = (int) $source->property_id;
        if (! self::enabled($pid)) {
            return;
        }
        foreach (self::SOURCES as $kind => [$class, $status]) {
            if (! $source instanceof $class || ($source->status ?? $status) !== $status) {
                continue;
            }
            try {
                DB::transaction(function () use ($pid, $kind, $source) {
                    if (! Property::where('is_active', true)->lockForUpdate()->find($pid) || ! self::enabled($pid)) {
                        return;
                    }
                    DB::table('owner_alerts')->insertOrIgnore([
                        'property_id' => $pid, 'kind' => $kind, 'source_id' => $source->getKey(),
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                });
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    /** The current unresolved queue, oldest first. Failed or uncertain sends are not retried
     * immediately; the next 48-hour reminder is a new summary of the then-current queue. */
    private function waitingSummary(int $pid): ?string
    {
        $query = WaitingListEntry::withoutGlobalScopes()->where('property_id', $pid)
            ->whereIn('status', ['waiting', 'offered']);
        $total = (clone $query)->count();
        if ($total === 0) {
            return null;
        }
        $last = MessageLog::withoutGlobalScopes()->where('property_id', $pid)
            ->where('kind', 'waitlist_digest')->whereIn('status', ['sending', 'sent', 'failed', 'uncertain'])
            ->latest('id')->first();
        if ($last && $last->created_at->gt(now()->subDays(2))
            && (clone $query)->where('created_at', '<=', $last->created_at)->exists()) {
            return null;
        }

        $prefix = "Pengelola, daftar tunggu: {$total} belum selesai.\n";
        $link = "\n".route('owner.waitlist');
        $lines = [];
        foreach ((clone $query)->orderBy('created_at')->orderBy('id')->limit(20)->get() as $entry) {
            $name = Str::limit(trim(preg_replace('/[\x00-\x1F\x7F*_~`]+/u', ' ', $entry->name)), 35);
            $line = (count($lines) + 1).'. '.$name.' ('.$entry->occupants.' org)';
            $candidate = [...$lines, $line];
            $remaining = $total - count($candidate);
            $body = $prefix.implode("\n", $candidate).($remaining ? "\n+ {$remaining} lainnya" : '').$link;
            if (strlen(mb_convert_encoding($body, 'UTF-16LE', 'UTF-8')) / 2 > 300) {
                break;
            }
            $lines = $candidate;
        }
        $remaining = $total - count($lines);

        return $prefix.implode("\n", $lines).($remaining ? "\n+ {$remaining} lainnya" : '').$link;
    }

    public function run(BotSender $sender): ?bool
    {
        $pid = (int) config('sodentna.property_id');
        if (! self::enabled($pid) || ! AutoMessenger::inWindow() || ! BotGuard::ready()) {
            return null;
        }
        $phone = Billing::phone((string) config('sodentna.owner_phone'));

        // Reserve the batch before the HTTP request. A timeout never requeues it.
        $claim = DB::transaction(function () use ($pid, $phone) {
            if (! Property::where('is_active', true)->lockForUpdate()->find($pid) || ! self::enabled($pid)) {
                return null;
            }
            $alerts = DB::table('owner_alerts')->where('property_id', $pid);
            $gap = max(10, (int) config('sodentna.interval', 10));
            $recent = MessageLog::withoutGlobalScopes()->where('property_id', $pid)
                ->whereIn('kind', ['owner_digest', 'waitlist_digest']);
            if ((clone $alerts)->where('claimed_at', '>', now()->subMinutes($gap))->exists()
                || (clone $recent)->where('created_at', '>', now()->subMinutes($gap))->exists()) {
                return null;
            }
            $batch = (clone $alerts)->where('status', 'queued')->orderBy('id')->limit(500)->lockForUpdate()->get();
            $lines = [];
            $ids = [];
            foreach (self::SOURCES as $kind => [$class, $status, $label, $route, $params]) {
                $items = $batch->where('kind', $kind);
                if ($items->isEmpty()) {
                    continue;
                }
                $active = $class::withoutGlobalScopes()->where('property_id', $pid)->where('status', $status)
                    ->whereIn('id', $items->pluck('source_id'))->pluck('id');
                if ($active->isEmpty()) {
                    continue;
                }
                $ids = array_merge($ids, $items->whereIn('source_id', $active)->pluck('id')->all());
                $lines[] = $active->count().' '.$label.' baru'.PHP_EOL.route($route, $params);
            }
            (clone $alerts)->whereIn('id', $batch->pluck('id')->diff($ids))->update(['status' => 'skipped', 'updated_at' => now()]);
            // Existing payment and application notifications take precedence; a waiting list
            // summary is sent at the next eligible run, not as a second HTTP request.
            $kind = 'owner_digest';
            if (! $ids) {
                $body = $this->waitingSummary($pid);
                if ($body === null) {
                    return null;
                }
                $kind = 'waitlist_digest';
            } else {
                $body = "Pengelola, ada yang perlu diperiksa di Kos Sodentna.\n\n".implode("\n\n", $lines);
            }
            (clone $alerts)->whereIn('id', $ids)->update(['status' => 'sending', 'claimed_at' => now(), 'updated_at' => now()]);
            $log = MessageLog::withoutGlobalScopes()->create(['property_id' => $pid, 'kind' => $kind,
                'channel' => 'whatsapp_bot', 'status' => 'sending', 'to_phone' => $phone, 'body' => $body]);

            return [$ids, $log];
        });
        if (! $claim) {
            return null;
        }
        [$ids, $log] = $claim;
        if (! self::enabled($pid)) {
            $log->update(['status' => 'skipped']);
            DB::table('owner_alerts')->whereIn('id', $ids)->update(['status' => 'skipped', 'updated_at' => now()]);
            return null;
        }
        $result = $sender->send($phone, $log->body);
        if ($result->deferred) {
            // Another caller won the global gate; no request went out, so keep this batch eligible.
            DB::transaction(function () use ($pid, $ids, $log) {
                Property::whereKey($pid)->lockForUpdate()->first();
                DB::table('owner_alerts')->whereIn('id', $ids)->where('status', 'sending')->update([
                    'status' => self::enabled($pid) ? 'queued' : 'skipped',
                    'claimed_at' => null, 'updated_at' => now(),
                ]);
                $log->delete();
            });
            return null;
        }
        $status = $result->status();
        $log->update(['status' => $status, 'error' => $result->error]);
        DB::table('owner_alerts')->whereIn('id', $ids)->update(['status' => $status, 'updated_at' => now()]);

        return $result->ok;
    }
}
