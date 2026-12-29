<?php

namespace App\Actions;

use App\Models\Checkout;
use App\Models\DepositSettlement;
use App\Models\Invoice;
use App\Models\Rental;
use App\Models\RentalHandover;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\RoomStatusLog;
use App\Models\User;
use App\Support\BillingSchedule;
use App\Support\Finance\DepositBalance;
use App\Support\Finance\MaintenanceDeposit;
use App\Support\Owner\Billing;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

class TransferRental
{
    public function handle(Rental $source, array $data, User $by): Rental
    {
        return DB::transaction(function () use ($source, $data, $by) {
            // Lock both rentals, then invoices. Same room is the serialization boundary.
            $room = Room::lockForUpdate()->findOrFail($source->room_id);
            $old = Rental::lockForUpdate()->findOrFail($source->id);
            $draft = Checkout::where('rental_id', $old->id)->lockForUpdate()->first();
            if ($old->room_id !== $room->id || $old->mode !== 'monthly'
                || !in_array($old->status, ['active', 'pending_checkout', 'ended'], true)
                || $old->outgoingHandover()->exists()
                || DepositSettlement::where('rental_id', $old->id)->exists()
                || ($draft && ($draft->status !== 'draft' || $draft->damages()->where('cost', '>', 0)->exists()))
                || MaintenanceDeposit::pending($old->id)->isNotEmpty()) {
                throw new DomainException('Sewa lama sudah diproses, memiliki potongan kerusakan, atau deposit sudah diselesaikan. Periksa terlebih dahulu.');
            }

            $date = Carbon::parse($data['handed_over_on'], BillingSchedule::TZ);
            $next = Carbon::parse($data['next_due_date'], BillingSchedule::TZ);
            $anchor = (int) ($old->billing_anchor_day ?: $old->start_date->day);
            if ($date->toDateString() < $old->start_date->toDateString() || $next->lt($date)
                || !$next->isSameDay(BillingSchedule::inMonth($next->year, $next->month, $anchor))) {
                throw new DomainException('Tanggal mulai tagihan berikutnya harus mengikuti TMT penghuni lama dan tidak sebelum serah terima.');
            }
            $bills = $old->invoices()->lockForUpdate()->get();
            foreach ($bills as $bill) {
                if ($bill->pendingProof()->exists() || ($bill->status === 'unpaid' && ($bill->payments()->exists() || $bill->period_start->lt($next)))) {
                    throw new DomainException('Selesaikan tagihan/bukti atau pembayaran sebagian penghuni lama dahulu.');
                }
                if ($bill->status === 'paid' && $bill->rent_amount > 0 && $bill->period_start->gte($next)) {
                    throw new DomainException('Periode tersebut sudah dibayar penghuni lama. Pilih tanggal tagihan setelah periode lunas.');
                }
            }
            // Prevent accidentally skipping a paid-through boundary or an entire billing month.
            $lastPaid = $bills->where('status', 'paid')->where('rent_amount', '>', 0)->sortByDesc('period_start')->first();
            if ($lastPaid && $next->lt(BillingSchedule::nextAfter($lastPaid->period_start, $anchor))) {
                throw new DomainException('Tanggal tagihan berikutnya tidak sesuai periode terakhir yang lunas.');
            }
            if ($next->gt(BillingSchedule::nextAfter($date, $anchor))) {
                throw new DomainException('Tanggal tagihan berikutnya terlalu jauh dari tanggal serah terima.');
            }
            $deposit = DepositBalance::received($old);
            if ($deposit !== DepositBalance::received($old, $date->toDateString()) || $deposit !== (int) $old->deposit_amount) {
                throw new DomainException('Deposit lama belum penuh atau diterima setelah tanggal serah terima. Periksa dulu.');
            }

            if (!empty($data['successor_id'])) {
                $new = Rental::where('room_id', $room->id)->lockForUpdate()->findOrFail($data['successor_id']);
                if ($new->property_id !== $old->property_id || $new->id === $old->id || $new->tenant_id === $old->tenant_id || $new->mode !== 'monthly'
                    || !in_array($new->status, ['active', 'reserved'], true)
                    || $new->incomingHandover()->exists() || $new->outgoingHandover()->exists()
                    || DepositSettlement::where('rental_id', $new->id)->exists()
                    || Checkout::where('rental_id', $new->id)->exists()) {
                    throw new DomainException('Pilih penghuni pengganti aktif/dipesan di kamar yang sama.');
                }
                foreach ($new->invoices()->lockForUpdate()->get() as $bill) {
                    if ($bill->status === 'paid' || $bill->payments()->exists() || $bill->pendingProof()->exists()) {
                        throw new DomainException('Penghuni pengganti sudah memiliki pembayaran atau bukti. Jangan alihkan otomatis.');
                    }
                    // Monthly invoices already generated may only be kept if on the inherited schedule.
                    if ($bill->kind === 'monthly' && $bill->status !== 'void' && $bill->period_start->gte($next)
                        && $bill->period_start->isSameDay(BillingSchedule::inMonth($bill->period_start->year, $bill->period_start->month, $anchor))) {
                        $bill->update(['rent_amount' => $new->rate, 'deposit_amount' => 0, 'total_amount' => $new->rate, 'due_date' => $bill->period_start,
                            'period_end' => BillingSchedule::nextAfter($bill->period_start, $anchor)->subDay()]);
                    } elseif ($bill->status === 'unpaid') {
                        $bill->update(['status' => 'void', 'void_reason' => 'Alih penghuni: tagihan awal tidak berlaku']);
                    } elseif ($bill->kind === 'monthly' && $bill->period_start->gte($next)
                        && $bill->period_start->isSameDay(BillingSchedule::inMonth($bill->period_start->year, $bill->period_start->month, $anchor))) {
                        throw new DomainException('Ada tagihan periode pengganti yang pernah dibatalkan. Periksa sebelum mengalihkan.');
                    }
                }
            } else {
                $phone = Billing::phone($data['phone']);
                $tenant = Tenant::where('phone', $phone)->lockForUpdate()->first();
                if ($tenant && ($tenant->id === $old->tenant_id || $tenant->rentals()->whereIn('status', ['active','reserved','pending_checkout'])->exists())) {
                    throw new DomainException('Nomor penghuni sudah memiliki sewa berjalan.');
                }
                $tenant ??= Tenant::create(['property_id' => $old->property_id, 'name' => $data['name'], 'phone' => $phone, 'status' => 'active']);
                $new = Rental::create(['property_id' => $old->property_id, 'tenant_id' => $tenant->id, 'room_id' => $room->id,
                    'mode' => 'monthly', 'occupants' => $old->occupants, 'rate' => $old->rate, 'deposit_amount' => $deposit,
                    'start_date' => $date, 'billing_anchor_day' => $anchor, 'next_due_date' => $next, 'status' => 'active']);
            }

            if (Rental::where('room_id', $room->id)->whereNotIn('id', [$new->id, $old->id])->whereIn('status', ['active','reserved','pending_checkout'])->exists()) {
                throw new DomainException('Ada penghuni lain yang masih menempati kamar ini.');
            }

            $old->invoices()->where('status', 'unpaid')->update(['status' => 'void', 'void_reason' => 'Periode berikutnya dialihkan ke penghuni pengganti']);
            if ($draft) $draft->update(['status' => 'handover', 'finalized_at' => now()]); // keep inspection history, no refund
            $old->update(['status' => 'ended', 'end_date' => $date, 'next_due_date' => null]);
            $new->update(['status' => 'active', 'start_date' => $date, 'end_date' => null, 'billing_anchor_day' => $anchor,
                'next_due_date' => $next, 'deposit_amount' => $deposit]);
            RentalHandover::create(['property_id' => $old->property_id, 'from_rental_id' => $old->id,
                'to_rental_id' => $new->id, 'handed_over_on' => $date, 'deposit_amount' => $deposit,
                'next_due_date' => $next, 'recorded_by' => $by->id]);
            if (!Rental::where('tenant_id', $old->tenant_id)->whereIn('status', ['active','reserved','pending_checkout'])->exists()) {
                Tenant::whereKey($old->tenant_id)->update(['status' => 'former']);
            }
            Tenant::whereKey($new->tenant_id)->update(['status' => 'active']);
            $from = $room->status;
            $room->update(['status' => 'occupied']);
            RoomStatusLog::create(['property_id' => $old->property_id, 'room_id' => $room->id,
                'from_status' => $from, 'to_status' => 'occupied', 'note' => 'Alih penghuni, tanpa pembayaran atau pengembalian deposit.', 'user_id' => $by->id]);

            return $new;
        }, 3);
    }
}
