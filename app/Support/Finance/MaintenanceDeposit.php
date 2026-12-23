<?php

namespace App\Support\Finance;

use App\Models\MaintenanceRecord;
use Illuminate\Support\Collection;

class MaintenanceDeposit
{
    public static function amount(MaintenanceRecord $record): int
    {
        // Stock prices are snapshots at time of use, never the current catalog price.
        return (int) $record->cost + (int) $record->movements->sum(fn ($m) => max(0, -$m->delta) * (int) $m->unit_cost);
    }

    public static function pending(int $rentalId): Collection
    {
        return MaintenanceRecord::where('rental_id', $rentalId)->where('charge_deposit', true)
            ->whereIn('status', ['reported', 'in_progress', 'done'])->with('movements')->orderBy('id')->get()
            ->map(fn ($record) => ['record' => $record, 'amount' => self::amount($record)])
            ->filter(fn ($entry) => $entry['amount'] > 0)->values();
    }
}
