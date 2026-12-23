<?php

namespace App\Actions;

use App\Models\Expense;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/** Stock changes. Every change is one movement row + the new stock, in one transaction. */
class Stock
{
    /** Purchase. When $totalCost > 0 and $asExpense, the cash-out is booked in the same transaction. */
    public function in(InventoryItem $item, int $qty, int $totalCost, bool $asExpense, string $method, string $date, ?string $rid, User $by): InventoryMovement
    {
        return DB::transaction(function () use ($item, $qty, $totalCost, $asExpense, $method, $date, $rid, $by) {
            $i = InventoryItem::lockForUpdate()->findOrFail($item->id);
            if (! $i->is_active) throw new DomainException('Barang diarsipkan. Aktifkan kembali terlebih dahulu.');
            if ($rid && ($existing = InventoryMovement::where('request_id', $rid)->first())) return $existing;
            $unit = intdiv($totalCost, max($qty, 1));

            $i->stock += $qty;
            $i->last_cost = $unit;
            $i->save();

            $m = InventoryMovement::create(['property_id' => $i->property_id, 'request_id' => $rid, 'inventory_item_id' => $i->id, 'item_ref' => $i->id, 'item_name' => $i->name, 'item_unit' => $i->unit, 'type' => 'in', 'delta' => $qty,
                'stock_after' => $i->stock, 'reason' => $asExpense ? 'Pembelian' : 'Tambah stok (tanpa kas)', 'moved_on' => $date, 'unit_cost' => $unit, 'user_id' => $by->id]);

            if ($asExpense && $totalCost > 0) {
                Expense::create(['property_id' => $i->property_id, 'spent_on' => $date, 'category' => 'Perlengkapan', 'amount' => $totalCost, 'method' => $method,
                    'description' => 'Beli ' . $qty . ' ' . $i->unit . ' ' . $i->name, 'inventory_movement_id' => $m->id, 'recorded_by' => $by->id]);
            }

            return $m;
        });
    }

    /** Usage (not an expense: it was already paid when bought). */
    public function out(InventoryItem $item, int $qty, string $reason, ?int $roomId, ?int $recordId, ?string $rid, User $by, ?string $date = null): InventoryMovement
    {
        return DB::transaction(function () use ($item, $qty, $reason, $roomId, $recordId, $rid, $by, $date) {
            $i = InventoryItem::lockForUpdate()->findOrFail($item->id);
            if (! $i->is_active) throw new DomainException('Barang diarsipkan. Aktifkan kembali terlebih dahulu.');
            if ($rid && ($existing = InventoryMovement::where('request_id', $rid)->first())) return $existing;
            if ($qty > $i->stock) throw new DomainException('Stok ' . $i->name . ' tidak cukup (tersisa ' . $i->stock . ' ' . $i->unit . ').');

            $i->stock -= $qty;
            $i->save();

            return InventoryMovement::create(['property_id' => $i->property_id, 'request_id' => $rid, 'inventory_item_id' => $i->id, 'item_ref' => $i->id, 'item_name' => $i->name, 'item_unit' => $i->unit, 'type' => 'out', 'delta' => -$qty,
                'stock_after' => $i->stock, 'reason' => $reason, 'moved_on' => $date ?? now('Asia/Jakarta')->toDateString(), 'unit_cost' => $i->last_cost, 'room_id' => $roomId, 'maintenance_record_id' => $recordId, 'user_id' => $by->id]);
        });
    }

    /** Stock count correction: set the real counted quantity. */
    public function adjust(InventoryItem $item, int $counted, string $reason, ?string $rid, User $by, ?string $date = null): InventoryMovement
    {
        return DB::transaction(function () use ($item, $counted, $reason, $rid, $by, $date) {
            $i = InventoryItem::lockForUpdate()->findOrFail($item->id);
            if (! $i->is_active) throw new DomainException('Barang diarsipkan. Aktifkan kembali terlebih dahulu.');
            if ($rid && ($existing = InventoryMovement::where('request_id', $rid)->first())) return $existing;
            $delta = $counted - $i->stock;
            if ($delta === 0) throw new DomainException('Jumlah sama dengan stok yang tercatat, tidak ada yang perlu disesuaikan.');

            $i->stock = $counted;
            $i->save();

            return InventoryMovement::create(['property_id' => $i->property_id, 'request_id' => $rid, 'inventory_item_id' => $i->id, 'item_ref' => $i->id, 'item_name' => $i->name, 'item_unit' => $i->unit, 'type' => 'adjust', 'delta' => $delta,
                'stock_after' => $counted, 'reason' => $reason, 'moved_on' => $date ?? now('Asia/Jakarta')->toDateString(), 'unit_cost' => $i->last_cost, 'user_id' => $by->id]);
        });
    }
}
