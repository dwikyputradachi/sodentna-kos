<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\HandoverInvitation;
use App\Models\Rental;
use App\Models\Room;
use App\Support\BillingSchedule;
use App\Support\CurrentProperty;
use App\Support\Finance\DepositBalance;
use App\Support\Owner\Billing;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HandoverInvitationController extends Controller
{
    public function store(Request $r, Rental $rental)
    {
        abort_unless(CurrentProperty::id() === $rental->property_id, 403);
        $r->merge(['phone' => preg_replace('/[\s\-\.]/', '', (string) $r->input('phone'))]);
        $d = $r->validate([
            'phone' => ['required', 'regex:/^(\+?62|0)8[0-9]{8,12}$/'],
            'handed_over_on' => ['required', 'date_format:Y-m-d'],
            'next_due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:handed_over_on'],
        ]);
        DB::transaction(function () use ($rental, $d, $r) {
            Room::lockForUpdate()->findOrFail($rental->room_id);
            $lease = Rental::lockForUpdate()->findOrFail($rental->id);
            $date = Carbon::parse($d['handed_over_on'], BillingSchedule::TZ);
            $next = Carbon::parse($d['next_due_date'], BillingSchedule::TZ);
            $anchor = (int) ($lease->billing_anchor_day ?: $lease->start_date->day);
            $phone = Billing::phone($d['phone']);
            $fail = fn ($m) => throw ValidationException::withMessages(['invitation' => $m]);
            if ($lease->status !== 'active' || $lease->mode !== 'monthly' || $lease->outgoingHandover()->exists()
                || $date->toDateString() < $lease->start_date->toDateString() || $date->gt(Carbon::today(BillingSchedule::TZ)->addDays(7))
                || !$next->isSameDay(BillingSchedule::inMonth($next->year, $next->month, $anchor))
                || $next->gt(BillingSchedule::nextAfter($date, $anchor))) {
                $fail('Periksa status sewa, tanggal serah terima (maksimal 7 hari ke depan), dan jadwal tagihan berikutnya.');
            }
            if ($phone === Billing::phone($lease->tenant->phone)) $fail('Gunakan nomor WhatsApp penghuni pengganti, bukan nomor penghuni lama.');
            $deposit = DepositBalance::received($lease);
            if ($deposit !== (int) $lease->deposit_amount) $fail('Deposit sewa lama belum diterima penuh. Periksa terlebih dahulu.');
            $active = HandoverInvitation::where('rental_id', $lease->id)->whereNull('revoked_at')->lockForUpdate()->get();
            foreach ($active as $invite) {
                $submitted = $invite->application()->lockForUpdate()->first();
                if ($submitted?->status === 'pending') $fail('Sudah ada pengajuan pengganti. Tinjau atau tolak pengajuan itu terlebih dahulu.');
                if (!$submitted) $invite->update(['revoked_at' => now()]);
            }
            HandoverInvitation::create([
                'property_id' => $lease->property_id, 'rental_id' => $lease->id, 'room_id' => $lease->room_id,
                'phone' => $phone, 'predecessor_name' => $lease->tenant->name, 'handed_over_on' => $date,
                'next_due_date' => $next, 'rate' => $lease->rate, 'deposit_amount' => $deposit,
                'occupants' => $lease->occupants, 'expires_at' => now()->addDays(7), 'created_by' => $r->user()->id,
            ]);
        }, 3);

        return back()->with('ok', 'Tautan pendaftaran siap dikirim.');
    }

    public function revoke(HandoverInvitation $invitation)
    {
        abort_unless(CurrentProperty::id() === $invitation->property_id, 403);
        DB::transaction(function () use ($invitation) {
            $invite = HandoverInvitation::lockForUpdate()->findOrFail($invitation->id);
            abort_if($invite->application()->lockForUpdate()->first(), 422, 'Tinjau pengajuan yang sudah dikirim melalui menu Pengajuan Sewa.');
            $invite->update(['revoked_at' => now()]);
        }, 3);
        return back()->with('ok', 'Tautan dibatalkan.');
    }
}
