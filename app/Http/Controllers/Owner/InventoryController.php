<?php

namespace App\Http\Controllers\Owner;

use App\Actions\Stock;
use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\Expense;
use App\Models\InventoryMovement;
use App\Models\Room;
use App\Support\CurrentProperty;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    public const OUT_REASONS = ['Dipakai untuk perbaikan', 'Habis terpakai', 'Rusak / hilang', 'Lainnya'];

    private function pid(): int
    {
        return CurrentProperty::id() ?? abort(403, 'Akun Anda belum terhubung ke properti.');
    }

    private function dateRules(): array
    {
        return ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.Carbon::today('Asia/Jakarta')->toDateString()];
    }

    private function done(string $message, ?InventoryItem $item = null)
    {
        $month = (string) request()->input('bulan', '');
        $params = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $month) ? ['bulan' => $month] : [];
        if ($item) $params += ['barang' => $item->id, 'arsip' => ! $item->is_active ? 1 : null];
        return redirect()->route('owner.inventory', $params)->with('ok', $message);
    }

    public function index(Request $r)
    {
        $pid = $this->pid();
        $q = trim((string) $r->query('q'));
        $archived = $r->boolean('arsip');
        $direction = in_array($r->query('jenis'), ['masuk', 'keluar'], true) ? $r->query('jenis') : 'semua';
        $today = Carbon::today('Asia/Jakarta');
        $monthInput = (string) $r->query('bulan', $today->format('Y-m'));
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $monthInput)
            ? Carbon::createFromFormat('!Y-m', $monthInput, 'Asia/Jakarta') : $today->copy()->startOfMonth();
        $month = $month->gt($today) ? $today->copy()->startOfMonth() : $month;
        $from = $month->toDateString();
        $until = $month->copy()->addMonth()->toDateString();

        $items = InventoryItem::where('is_active', ! $archived)
            ->when($q !== '', fn ($x) => $x->where('name', 'like', "%$q%"))
            ->withCount('movements')->with(['movements' => fn ($m) => $m->reorder()->orderByDesc('moved_on')->orderByDesc('id')
                ->with(['item', 'room', 'record', 'user'])->withSum(['expenses as cash_spent' => fn ($e) => $e->whereNull('voided_at')], 'amount')->limit(10)])
            ->orderBy('name')->paginate(25)->withQueryString();
        $active = InventoryItem::where('is_active', true);
        $selected = $r->integer('barang');

        // Actual posted expenses, not estimated value of stock used. Include deleted items in the total.
        $costs = Expense::join('inventory_movements as movement', 'movement.id', '=', 'expenses.inventory_movement_id')
            ->where('expenses.property_id', $pid)->where('movement.property_id', $pid)
            ->whereNull('expenses.voided_at')->where('expenses.spent_on', '>=', $from)->where('expenses.spent_on', '<', $until)
            ->selectRaw('movement.item_ref, SUM(expenses.amount) as total')->groupBy('movement.item_ref')->pluck('total', 'item_ref');

        $history = InventoryMovement::where('moved_on', '>=', $from)->where('moved_on', '<', $until)
            ->when($direction === 'masuk', fn ($m) => $m->where('delta', '>', 0))
            ->when($direction === 'keluar', fn ($m) => $m->where('delta', '<', 0))
            ->when($q !== '', fn ($m) => $m->where(fn ($x) => $x->where('item_name', 'like', "%$q%")->orWhereHas('item', fn ($i) => $i->where('name', 'like', "%$q%"))))
            ->with(['item', 'room', 'record', 'user'])->withSum(['expenses as cash_spent' => fn ($e) => $e->whereNull('voided_at')], 'amount')
            ->orderByDesc('moved_on')->orderByDesc('id')->paginate(15, ['*'], 'riwayat')->withQueryString();

        return view('owner.inventory', [
            'items' => $items, 'q' => $q, 'archived' => $archived, 'selected' => $selected,
            'count' => (clone $active)->count(), 'empty' => (clone $active)->where('stock', '<=', 0)->count(),
            'archivedCount' => InventoryItem::where('is_active', false)->count(),
            'history' => $history, 'costs' => $costs, 'spent' => (int) $costs->sum(),
            'month' => $month->format('Y-m'), 'direction' => $direction,
            'rooms' => Room::orderBy('code')->get(['id', 'code']), 'reasons' => self::OUT_REASONS,
        ]);
    }

    public function store(Request $r, Stock $stock)
    {
        $pid = $this->pid();
        if (is_string($r->input('rid')) && $this->seen($r->input('rid'))) return $this->done('Barang ini sudah tercatat.');
        $d = $r->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('inventory_items', 'name')->where('property_id', $pid)],
            'unit' => ['nullable', 'string', 'max:20'], 'initial' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'unit_cost' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'source' => ['nullable', 'in:existing,purchase'], 'method' => ['required_if:source,purchase', 'nullable', 'in:cash,transfer'],
            'spent_on' => $this->dateRules(), 'rid' => ['nullable', 'string', 'max:40'],
        ]);
        $qty = (int) ($d['initial'] ?? 0);
        $price = (int) ($d['unit_cost'] ?? 0);
        $buy = ($d['source'] ?? 'existing') === 'purchase';
        if ($buy && ($qty < 1 || $price < 1 || $qty * $price > 1000000000)) {
            return back()->withInput()->withErrors(['initial' => 'Pembelian baru harus memiliki jumlah dan harga positif (maksimal Rp 1 miliar).']);
        }
        $date = $d['spent_on'] ?? now('Asia/Jakarta')->toDateString();
        $item = DB::transaction(function () use ($pid, $d, $qty, $price, $buy, $stock, $date, $r) {
            $item = InventoryItem::create(['property_id' => $pid, 'name' => $d['name'], 'unit' => $d['unit'] ?? 'pcs',
                'min_stock' => 0, 'last_cost' => $price]);
            if ($qty > 0) {
                if ($buy) {
                    $stock->in($item, $qty, $qty * $price, true, $d['method'], $date, $d['rid'] ?? null, $r->user());
                } else {
                    $stock->adjust($item, $qty, 'Stok awal', $d['rid'] ?? null, $r->user(), $date);
                }
            }

            return $item;
        });

        return $this->done($buy ? 'Barang ditambahkan dan pembelian masuk Buku Kas.' : 'Barang ditambahkan.', $item);
    }

    public function show(InventoryItem $item)
    {
        $this->pid();
        return view('owner.inventory-show', [
            'item' => $item, 'moves' => InventoryMovement::with(['item', 'room', 'record', 'user'])->withSum(['expenses as cash_spent' => fn ($e) => $e->whereNull('voided_at')], 'amount')->where('inventory_item_id', $item->id)
                ->orderByDesc('moved_on')->orderByDesc('id')->paginate(30),
        ]);
    }

    public function update(Request $r, InventoryItem $item)
    {
        $pid = $this->pid();
        $d = $r->validate(['name' => ['sometimes', 'required', 'string', 'max:80', Rule::unique('inventory_items', 'name')->where('property_id', $pid)->ignore($item->id)],
            'unit' => ['nullable', 'string', 'max:20'], 'location' => ['nullable', 'string', 'max:60']]);
        $item->update(array_filter($d, fn ($v) => $v !== null));

        return $this->done('Data barang diperbarui.', $item);
    }

    public function destroy(Request $r, InventoryItem $item)
    {
        $pid = $this->pid();
        DB::transaction(function () use ($item, $pid, $r) {
            $item = InventoryItem::where('property_id', $pid)->lockForUpdate()->findOrFail($item->id);
            // A deletion removes remaining stock from the catalog, not money from the cash ledger.
            if ($item->stock !== 0) {
                InventoryMovement::create([
                    'property_id' => $pid, 'inventory_item_id' => $item->id, 'item_ref' => $item->id,
                    'item_name' => $item->name, 'item_unit' => $item->unit, 'type' => 'adjust',
                    'delta' => -$item->stock, 'stock_after' => 0, 'reason' => 'Barang dihapus dari persediaan',
                    'moved_on' => now('Asia/Jakarta')->toDateString(), 'unit_cost' => $item->last_cost,
                    'user_id' => $r->user()->id,
                ]);
            }
            $item->delete(); // FK clears the item link; movement snapshots and expense links stay intact.
        });

        return $this->done('Barang dihapus. Riwayat dan Buku Kas tetap tersimpan.');
    }

    public function restore(InventoryItem $item)
    {
        $this->pid();
        $item->update(['is_active' => true]);

        return $this->done('Barang dikembalikan ke daftar persediaan.', $item);
    }

    private function seen(?string $rid): bool
    {
        return ! empty($rid) && InventoryMovement::where('request_id', $rid)->exists();
    }

    public function stockIn(Request $r, InventoryItem $item, Stock $stock)
    {
        $this->pid();
        $d = $r->validate(['rid' => ['nullable', 'string', 'max:40'], 'qty' => ['required', 'integer', 'min:1', 'max:100000'],
            'unit_cost' => ['nullable', 'integer', 'min:0', 'max:1000000000'], 'total_cost' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'method' => ['required', 'in:cash,transfer'], 'spent_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.Carbon::today('Asia/Jakarta')->toDateString()]]);
        if ($this->seen($d['rid'] ?? null)) return $this->done('Pembelian ini sudah tercatat.', $item);
        $total = isset($d['unit_cost']) ? (int) $d['unit_cost'] * (int) $d['qty'] : (int) ($d['total_cost'] ?? 0);
        if ($total > 1000000000 || ($r->boolean('as_expense') && $total <= 0)) {
            return back()->withInput()->withErrors(['unit_cost' => 'Total pembelian harus lebih dari Rp 0 dan maksimal Rp 1 miliar.']);
        }
        try {
            $stock->in($item, (int) $d['qty'], $total, $r->boolean('as_expense'), $d['method'], $d['spent_on'], $d['rid'] ?? null, $r->user());
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['qty' => $e->getMessage()]);
        }

        return $this->done('Stok bertambah'.($r->boolean('as_expense') ? ' dan pembelian dicatat di Buku Kas.' : '.'), $item);
    }

    public function stockOut(Request $r, InventoryItem $item, Stock $stock)
    {
        $pid = $this->pid();
        $d = $r->validate(['rid' => ['nullable', 'string', 'max:40'], 'qty' => ['required', 'integer', 'min:1', 'max:100000'],
            'reason' => ['required', Rule::in(self::OUT_REASONS)], 'note' => ['nullable', 'string', 'max:80'],
            'moved_on' => $this->dateRules(), 'room_id' => ['nullable', Rule::exists('rooms', 'id')->where('property_id', $pid)]]);
        if ($this->seen($d['rid'] ?? null)) return $this->done('Pemakaian ini sudah tercatat.', $item);
        try {
            $reason = $d['reason'].(! empty($d['note']) ? ' — '.$d['note'] : '');
            $stock->out($item, (int) $d['qty'], $reason, $d['room_id'] ?? null, null, $d['rid'] ?? null, $r->user(), $d['moved_on'] ?? null);
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['qty' => $e->getMessage()]);
        }

        return $this->done('Stok dikurangi. Tidak ada pengeluaran kas baru.', $item);
    }

    public function adjust(Request $r, InventoryItem $item, Stock $stock)
    {
        $this->pid();
        $d = $r->validate(['rid' => ['nullable', 'string', 'max:40'], 'counted' => ['required', 'integer', 'min:0', 'max:100000'],
            'reason' => ['required', 'string', 'max:120'], 'moved_on' => $this->dateRules()]);
        if ($this->seen($d['rid'] ?? null)) return $this->done('Penyesuaian ini sudah tercatat.', $item);
        try {
            $stock->adjust($item, (int) $d['counted'], $d['reason'], $d['rid'] ?? null, $r->user(), $d['moved_on'] ?? null);
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['counted' => $e->getMessage()]);
        }

        return $this->done('Stok disesuaikan dengan hasil hitung.', $item);
    }
}
