<?php

namespace App\Actions;

use App\Models\HandoverInvitation;
use App\Models\Rental;
use App\Models\RentalApplication;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use App\Support\BillingSchedule;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

/** The submitted form, the account, and the actual transfer commit together. */
class ApproveHandoverApplication
{
    public function handle(RentalApplication $application, User $by): array
    {
        return DB::transaction(function () use ($application, $by) {
            $a = RentalApplication::lockForUpdate()->findOrFail($application->id);
            if ($a->status !== 'pending' || !$a->handover_invitation_id) throw new DomainException('Pengajuan sudah diproses.');
            $invite = HandoverInvitation::lockForUpdate()->findOrFail($a->handover_invitation_id);
            Room::lockForUpdate()->findOrFail($invite->room_id);
            $source = Rental::lockForUpdate()->findOrFail($invite->rental_id);
            if ($invite->revoked_at || $invite->property_id !== $a->property_id || !$invite->matches($source)
                || $invite->phone !== $a->phone || $a->room_id !== $invite->room_id
                || (int) $a->occupants !== (int) $invite->occupants || $a->mode !== 'monthly'
                || !$a->start_date->isSameDay($invite->handed_over_on)
                || $invite->handed_over_on->toDateString() > Carbon::today(BillingSchedule::TZ)->toDateString()) {
                throw new DomainException('Data sewa berubah atau tanggal serah terima belum tiba. Periksa kembali pengajuan.');
            }
            if ($invite->next_due_date->toDateString() < Carbon::today(BillingSchedule::TZ)->toDateString()) {
                // Don't silently move a completed past period to the successor.
                throw new DomainException('Tanggal tagihan berikutnya sudah lewat. Periksa pembayaran dan buat pengajuan baru bila perlu.');
            }

            $user = User::where('phone', $a->phone)->lockForUpdate()->first();
            $existing = Tenant::withoutGlobalScopes()->where('phone', $a->phone)->lockForUpdate()->get();
            if ($a->phone === $source->tenant->phone || ($user && $user->role !== User::TENANT)
                || $existing->contains(fn ($t) => $t->property_id !== $a->property_id || $t->id === $source->tenant_id
                    || $t->rentals()->withoutGlobalScopes()->whereIn('status', ['active','reserved','pending_checkout'])->exists())
                || ($user && Tenant::withoutGlobalScopes()->where('user_id', $user->id)->where('property_id', '!=', $a->property_id)->exists())) {
                throw new DomainException('Nomor sudah digunakan penghuni/akun lain. Periksa identitas dan gunakan nomor pengganti yang benar.');
            }
            if ($existing->contains(fn ($t) => $t->id_number && $t->id_number !== $a->id_number)) {
                throw new DomainException('Identitas berbeda dengan data lama pada nomor tersebut.');
            }
            if (($user && ($existing->isEmpty()
                    || Tenant::withoutGlobalScopes()->where('user_id', $user->id)->whereNotIn('id', $existing->pluck('id'))->exists()))
                || $existing->contains(fn ($t) => $t->user_id && $t->user_id !== $user?->id)) {
                throw new DomainException('Nomor telah memiliki akun yang terkait data lain. Periksa data akun terlebih dahulu.');
            }

            $rental = app(TransferRental::class)->handle($source, [
                'name' => $a->name, 'phone' => $a->phone, 'handed_over_on' => $invite->handed_over_on->toDateString(),
                'next_due_date' => $invite->next_due_date->toDateString(),
            ], $by);
            $user ??= User::create(['name' => $a->name, 'phone' => $a->phone, 'role' => User::TENANT]);
            $user->update(['name' => $a->name, 'is_active' => true]);
            $tenant = $rental->tenant;
            $tenant->update([
                'user_id' => $user->id, 'name' => $a->name, 'birth_place' => $a->birth_place, 'birth_date' => $a->birth_date,
                'address' => $a->address, 'id_number' => $a->id_number, 'job' => $a->job, 'institution' => $a->institution,
                'emergency_name' => $a->emergency_name, 'emergency_relation' => $a->emergency_relation,
                'emergency_phone' => $a->emergency_phone, 'emergency_address' => $a->emergency_address,
                'id_doc_path' => $a->id_doc_path, 'religion' => $a->religion, 'status' => 'active',
            ]);
            $rental->update(['application_id' => $a->id, 'co_occupant_name' => $a->name_2]);
            $a->update(['status' => 'approved', 'tenant_id' => $tenant->id, 'reviewed_by' => $by->id, 'reviewed_at' => now()]);
            $plain = $user->password ? null : app(IssuePassword::class)->handle($user);

            return [$rental, $plain, $user];
        }, 3);
    }
}
