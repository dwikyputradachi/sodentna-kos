<?php

namespace App\Support\Finance;

use App\Models\InventoryMovement;
use Illuminate\Support\Collection;

class InventoryReport
{
    public static function movements(int $pid, array $period): Collection
    {
        return InventoryMovement::where('inventory_movements.property_id', $pid)
            ->where('moved_on', '>=', $period['from']->toDateString())
            ->where('moved_on', '<', $period['to']->copy()->addDay()->toDateString())
            ->with(['item', 'room', 'record'])->orderBy('moved_on')->orderBy('id')->get();
    }

    public static function summary(Collection $moves): Collection
    {
        return $moves->groupBy(fn ($m) => $m->item_ref ?? $m->inventory_item_id ?? ('movement-'.$m->id))->map(function ($group) {
            $last = $group->last();
            return ['name' => $last->displayName(), 'unit' => $last->displayUnit(),
                'in' => (int) $group->where('delta', '>', 0)->sum('delta'),
                'out' => -(int) $group->where('delta', '<', 0)->sum('delta'),
                'used' => -(int) $group->where('type', 'out')->sum('delta')];
        })->sortBy('name')->values();
    }

    public static function addSheets(SimpleXlsx $xlsx, Collection $moves): SimpleXlsx
    {
        $summary = [[['b', 'Barang'], ['b', 'Satuan'], ['b', 'Masuk'], ['b', 'Keluar (termasuk koreksi)'], ['b', 'Pemakaian aktual']]];
        foreach (self::summary($moves) as $row) {
            $summary[] = [$row['name'], $row['unit'], $row['in'], $row['out'], $row['used']];
        }
        $detail = [[['b', 'Tanggal'], ['b', 'Barang'], ['b', 'Satuan'], ['b', 'Masuk'], ['b', 'Keluar'], ['b', 'Sisa saat dicatat'], ['b', 'Harga satuan tercatat'], ['b', 'Keterangan'], ['b', 'Kamar'], ['b', 'Tiket']]];
        foreach ($moves as $m) {
            $detail[] = [$m->moved_on, $m->displayName(), $m->displayUnit(), max(0, $m->delta), max(0, -$m->delta), $m->stock_after,
                $m->unit_cost !== null ? (int) $m->unit_cost : null, $m->reason, $m->room?->code, $m->record?->code()];
        }

        return $xlsx->addSheet('Ringkasan Barang', $summary, [42, 14, 15, 27, 21])
            ->addSheet('Keluar Masuk Barang', $detail, [15, 42, 14, 12, 12, 20, 23, 55, 15, 15]);
    }
}
