<?php

namespace App\Http\Controllers\Owner;

use App\Actions\Stock;
use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Room;
use App\Support\CurrentProperty;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    public const OUT_REASONS = ['Dipakai untuk perbaikan', 'Habis terpakai', 'Rusak / hilang', 'Lainnya'];

    private function pid(): int
    {
        return CurrentProperty::id() ?? abort(403, 'Akun Anda belum terhubung ke properti.');
    }

    public function index(Request $r)
    {
        $this->pid();
        $q = trim((string) $r->query('q'));
        $items = InventoryItem::where('is_active', true)->when($q !== '', fn ($x) => $x->where('name', 'like', "%$q%"))->orderBy('name')->get();

        return view('owner.inventory', [
            'items' => $items, 'q' => $q, 'low' => $items->filter(fn ($i) => $i->status() !== 'Aman')->count(),
            'value' => (int) $items->sum(fn ($i) => max($i->stock, 0) * $i->last_cost),
            'moves' => InventoryMovement::with(['item', 'room'])->orderByDesc('id')->limit(8)->get(),
        ]);
    }

    public function store(Request $r, Stock $stock)
    {
        $pid = $this->pid();
        $d = $r->validate(['name' => ['required', 'string', 'max:80', Rule::unique('inventory_items', 'name')->where('property_id', $pid)], 'unit' => ['required', 'string', 'max:20'],
            'min_stock' => ['nullable', 'integer', 'min:0', 'max:100000'], 'location' => ['nullable', 'string', 'max:60'], 'initial' => ['nullable', 'integer', 'min:0', 'max:100000']]);

        $item = InventoryItem::create(['property_id' => $pid, 'name' => $d['name'], 'unit' => $d['unit'], 'min_stock' => $d['min_stock'] ?? 0, 'location' => $d['location'] ?? null]);
        if (($d['initial'] ?? 0) > 0) $stock->adjust($item, (int) $d['initial'], 'Stok awal', null, $r->user());

        return redirect()->route('owner.inventory.show', $item)->with('ok', 'Barang ditambahkan.');
    }

    public function show(InventoryItem $item)
    {
        return view('owner.inventory-show', [
            'item' => $item, 'moves' => InventoryMovement::with(['room', 'record', 'user'])->where('inventory_item_id', $item->id)->orderByDesc('id')->limit(100)->get(),
            'rooms' => Room::orderBy('code')->get(['id', 'code']), 'reasons' => self::OUT_REASONS, 'rid' => (string) Str::uuid(),
        ]);
    }

    public function update(Request $r, InventoryItem $item)
    {
        $d = $r->validate(['unit' => ['required', 'string', 'max:20'], 'min_stock' => ['required', 'integer', 'min:0', 'max:100000'], 'location' => ['nullable', 'string', 'max:60']]);
        $item->update($d);

        return back()->with('ok', 'Data barang diperbarui.');
    }

    private function seen(?string $rid): bool
    {
        return ! empty($rid) && InventoryMovement::where('request_id', $rid)->exists();
    }

    public function stockIn(Request $r, InventoryItem $item, Stock $stock)
    {
        $d = $r->validate(['rid' => ['nullable', 'string', 'max:40'], 'qty' => ['required', 'integer', 'min:1', 'max:100000'], 'total_cost' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'method' => ['required', 'in:cash,transfer'], 'spent_on' => ['required', 'date', 'before_or_equal:' . Carbon::today('Asia/Jakarta')->toDateString()]]);

        if ($this->seen($d['rid'] ?? null)) return back()->with('ok', 'Pembelian ini sudah tercatat.');

        $stock->in($item, (int) $d['qty'], (int) ($d['total_cost'] ?? 0), $r->boolean('as_expense'), $d['method'], $d['spent_on'], $d['rid'] ?? null, $r->user());
        $booked = $r->boolean('as_expense') && (int) ($d['total_cost'] ?? 0) > 0;

        return back()->with('ok', 'Stok bertambah' . ($booked ? ' dan pembelian dicatat di pengeluaran.' : '.'));
    }

    public function stockOut(Request $r, InventoryItem $item, Stock $stock)
    {
        $pid = $this->pid();
        $d = $r->validate(['rid' => ['nullable', 'string', 'max:40'], 'qty' => ['required', 'integer', 'min:1', 'max:100000'], 'reason' => ['required', Rule::in(self::OUT_REASONS)],
            'room_id' => ['nullable', Rule::exists('rooms', 'id')->where('property_id', $pid)]]);

        if ($this->seen($d['rid'] ?? null)) return back()->with('ok', 'Pemakaian ini sudah tercatat.');

        try {
            $stock->out($item, (int) $d['qty'], $d['reason'], $d['room_id'] ?? null, null, $d['rid'] ?? null, $r->user());
        } catch (DomainException $e) {
            return back()->withErrors(['qty' => $e->getMessage()]);
        }

        return back()->with('ok', 'Stok dikurangi.');
    }

    public function adjust(Request $r, InventoryItem $item, Stock $stock)
    {
        $d = $r->validate(['rid' => ['nullable', 'string', 'max:40'], 'counted' => ['required', 'integer', 'min:0', 'max:100000'], 'reason' => ['required', 'string', 'max:120']]);

        if ($this->seen($d['rid'] ?? null)) return back()->with('ok', 'Penyesuaian ini sudah tercatat.');

        try {
            $stock->adjust($item, (int) $d['counted'], $d['reason'], $d['rid'] ?? null, $r->user());
        } catch (DomainException $e) {
            return back()->withErrors(['counted' => $e->getMessage()]);
        }

        return back()->with('ok', 'Stok disesuaikan dengan hasil hitung.');
    }
}
