<?php

namespace App\Actions;

use App\Models\Expense;
use App\Models\MaintenanceRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** One transaction: the record's cost AND its cash-out entry. Changing the cost cancels the old entry, so it is never counted twice. */
class SetMaintenanceCost
{
    public function handle(MaintenanceRecord $rec, int $amount, string $method, string $spentOn, User $by): void
    {
        DB::transaction(function () use ($rec, $amount, $method, $spentOn, $by) {
            $r = MaintenanceRecord::lockForUpdate()->findOrFail($rec->id);

            Expense::where('maintenance_record_id', $r->id)->whereNull('voided_at')->update(['voided_at' => now(), 'void_reason' => 'Biaya perbaikan diperbarui']);

            if ($amount > 0) {
                Expense::create(['property_id' => $r->property_id, 'spent_on' => $spentOn, 'category' => 'Perbaikan & pemeliharaan', 'amount' => $amount, 'method' => $method,
                    'description' => 'Perbaikan: ' . $r->title . ' (' . $r->code() . ')', 'room_id' => $r->room_id, 'maintenance_record_id' => $r->id, 'recorded_by' => $by->id]);
            }

            $r->update(['cost' => $amount]);
        });
    }
}
