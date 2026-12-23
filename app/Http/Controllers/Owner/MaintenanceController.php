<?php

namespace App\Http\Controllers\Owner;

use App\Actions\CreateMaintenanceRecord;
use App\Actions\MaintenanceWorkflow;
use App\Actions\SetMaintenanceCost;
use App\Actions\Stock;
use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\MaintenanceRecord as Rec;
use App\Models\Room;
use App\Models\Rental;
use App\Models\DepositSettlement;
use App\Support\CurrentProperty;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MaintenanceController extends Controller
{
    private function pid(): int
    {
        return CurrentProperty::id() ?? abort(403, 'Akun Anda belum terhubung ke properti.');
    }

    public function index(Request $r)
    {
        $this->pid();
        $status = in_array($r->query('status'), ['terbuka', 'selesai', 'semua'], true) ? $r->query('status') : 'terbuka';
        $q = trim((string) $r->query('q'));
        $today = Carbon::today('Asia/Jakarta');

        $query = Rec::with(['room', 'rental.tenant'])->orderByDesc('reported_on')->orderByDesc('id');
        if ($status === 'terbuka') $query->whereIn('status', ['reported', 'in_progress']);
        if ($status === 'selesai') $query->whereIn('status', ['done', 'cancelled']);
        if ($q !== '') {
            $query->where(fn ($w) => $w->where('title', 'like', "%$q%")->orWhere('vendor', 'like', "%$q%")->orWhereHas('room', fn ($x) => $x->where('code', 'like', "%$q%")));
        }

        return view('owner.maintenance', [
            'records' => $query->limit(200)->get(), 'status' => $status, 'q' => $q, 'rid' => (string) Str::uuid(),
            'rooms' => Room::orderBy('code')->get(['id', 'code']), 'categories' => Rec::CATEGORIES,
            'stats' => [
                'open' => Rec::where('status', 'reported')->count(), 'working' => Rec::where('status', 'in_progress')->count(),
                'done' => Rec::where('status', 'done')->whereDate('completed_on', '>=', $today->copy()->startOfMonth()->toDateString())->count(),
                'cost' => (int) Rec::where('status', 'done')->whereDate('completed_on', '>=', $today->copy()->startOfMonth()->toDateString())->sum('cost'),
            ],
        ]);
    }

    public function store(Request $r, CreateMaintenanceRecord $action)
    {
        $pid = $this->pid();
        $d = $r->validate([
            'rid' => ['nullable', 'string', 'max:40'],
            'room_id' => ['required', Rule::exists('rooms', 'id')->where('property_id', $pid)],
            'title' => ['required', 'string', 'max:120'], 'category' => ['required', Rule::in(Rec::CATEGORIES)],
            'severity' => ['required', Rule::in(array_keys(Rec::SEVERITIES))], 'cause' => ['nullable', Rule::in(array_keys(Rec::CAUSES))],
            'description' => ['nullable', 'string', 'max:1000'], 'reported_on' => ['required', 'date', 'before_or_equal:' . Carbon::today('Asia/Jakarta')->toDateString()],
            'block_room' => ['nullable', 'boolean'], 'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);

        if (! empty($d['rid']) && Rec::where('request_id', $d['rid'])->exists()) {
            return redirect()->route('owner.maintenance')->with('ok', 'Tiket ini sudah tercatat.');
        }

        $rec = $action->handle(['request_id' => $d['rid'] ?? null, 'block_room' => $r->boolean('block_room'), 'cause' => $d['cause'] ?? 'unknown',
            'photos' => $r->file('photo') ? [$r->file('photo')->store('perbaikan')] : null] + $d, $r->user());

        return redirect()->route('owner.maintenance.show', $rec)->with('ok', 'Tiket ' . $rec->code() . ' dibuat.');
    }

    public function show(Rec $record)
    {
        $record->load(['room.floor', 'rental.tenant']);

        return view('owner.maintenance-show', [
            'rec' => $record, 'items' => InventoryItem::where('is_active', true)->where('stock', '>', 0)->orderBy('name')->get(),
            'used' => InventoryMovement::with('item')->where('maintenance_record_id', $record->id)->orderByDesc('id')->get(),
            'expenses' => Expense::where('maintenance_record_id', $record->id)->orderByDesc('id')->get(), 'rid' => (string) Str::uuid(),
        ]);
    }

    public function update(Request $r, Rec $record)
    {
        $d = $r->validate(['cause' => ['required', Rule::in(array_keys(Rec::CAUSES))], 'severity' => ['required', Rule::in(array_keys(Rec::SEVERITIES))],
            'vendor' => ['nullable', 'string', 'max:80'], 'description' => ['nullable', 'string', 'max:1000']]);
        $record->update($d);

        return back()->with('ok', 'Tiket diperbarui.');
    }

    public function transition(Request $r, Rec $record, string $to, MaintenanceWorkflow $flow, Stock $stock, SetMaintenanceCost $setCost)
    {
        $pid = $this->pid();

        $d = [];
        if ($to === 'start') {
            $d = $r->validate([
                'rid' => ['nullable', 'string', 'max:40'],
                'source' => ['nullable', 'in:stock,manual'],
                'charge_deposit' => ['nullable', 'boolean'],
                'item_id' => ['nullable', Rule::exists('inventory_items', 'id')->where('property_id', $pid)->where('is_active', true)],
                'qty' => ['nullable', 'integer', 'min:1', 'max:1000'],
                'manual_name' => ['required_if:source,manual', 'nullable', 'string', 'max:100'],
                'manual_qty' => ['required_if:source,manual', 'nullable', 'integer', 'min:1', 'max:1000'],
                'manual_unit' => ['nullable', 'string', 'max:20'],
                'manual_price' => ['required_if:source,manual', 'nullable', 'integer', 'min:0', 'max:1000000000'],
            ], [
                'manual_name.required_if' => 'Nama barang atau jasa wajib diisi.',
                'manual_price.required_if' => 'Harga satuan wajib diisi.',
            ]);

        }
        try {
            DB::transaction(function () use ($r, $record, $to, $d, $stock, $setCost, $flow) {
                $rental = $record->rental_id ? Rental::lockForUpdate()->find($record->rental_id) : null;
                $record = Rec::lockForUpdate()->findOrFail($record->id);
                if ($to === 'start') {
                    if ($record->status !== 'reported') throw new DomainException('Tiket ini sudah diproses.');
                    $charge = $r->boolean('charge_deposit');
                    if ($charge && (! $rental || ! in_array($rental->status, ['active', 'pending_checkout'], true) || DepositSettlement::where('rental_id', $rental->id)->exists())) {
                        throw new DomainException('Potong deposit hanya tersedia untuk penghuni dengan sewa yang belum diselesaikan.');
                    }
                    $record->update(['charge_deposit' => $charge]);
                    // Legacy drafts may have manually imported this ticket. The explicit choice replaces that draft row.
                    \App\Models\CheckoutDamage::where('maintenance_record_id', $record->id)
                        ->whereIn('checkout_id', \App\Models\Checkout::where('rental_id', $record->rental_id)->where('status', 'draft')->select('id'))->delete();
                    if (($d['source'] ?? 'stock') === 'stock' && ! empty($d['item_id'])) {
                        $stock->out(InventoryItem::findOrFail($d['item_id']), (int) ($d['qty'] ?? 1),
                            'Dipakai untuk '.$record->code(), $record->room_id, $record->id, $d['rid'] ?? null, $r->user());
                    } elseif (($d['source'] ?? '') === 'manual') {
                        $qty = (int) ($d['manual_qty'] ?? 1);
                        $unit = trim((string) ($d['manual_unit'] ?? 'unit')) ?: 'unit';
                        $price = (int) ($d['manual_price'] ?? 0);
                        $total = $qty * $price;
                        if ($total > 1000000000) throw new DomainException('Total biaya perbaikan maksimal Rp 1 miliar.');
                        $record->update(['vendor' => mb_substr("{$d['manual_name']} ({$qty} {$unit} × Rp ".number_format($price, 0, ',', '.').")", 0, 80)]);
                        if ($total > 0) $setCost->handle($record, $total, 'cash', Carbon::today('Asia/Jakarta')->toDateString(), $r->user());
                    }
                    $flow->start($record, $r->user());
                } elseif ($to === 'complete') {
                    $flow->complete($record, $r->user());
                } else {
                    if ($record->charge_deposit && $rental && DepositSettlement::where('rental_id', $rental->id)->exists()) {
                        throw new DomainException('Deposit penghuni sudah diselesaikan. Tiket tidak bisa dibatalkan.');
                    }
                    $flow->cancel($record, $r->user());
                }
            });
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['qty' => $e->getMessage()])->with('err', $e->getMessage());
        }

        return back()->with('ok', match ($to) {
            'start' => 'Perbaikan disetujui dan masuk daftar Sedang Dikerjakan.',
            'complete' => 'Perbaikan ditandai selesai.',
            'cancel' => 'Tiket perbaikan dibatalkan.',
        });
    }

    public function cost(Request $r, Rec $record, SetMaintenanceCost $action)
    {
        $d = $r->validate(['amount' => ['required', 'integer', 'min:0', 'max:1000000000'], 'method' => ['required', 'in:cash,transfer'],
            'spent_on' => ['required', 'date', 'before_or_equal:' . Carbon::today('Asia/Jakarta')->toDateString()]]);
        try {
            DB::transaction(function () use ($record, $action, $d, $r) {
                $this->lockCharge($record);
                $action->handle($record, (int) $d['amount'], $d['method'], $d['spent_on'], $r->user());
            });
        } catch (DomainException $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }

        return back()->with('ok', (int) $d['amount'] > 0 ? 'Biaya dicatat dan masuk ke pengeluaran (Keuangan).' : 'Biaya dikosongkan dan pengeluaran terkait dibatalkan.');
    }

    public function addPhoto(Request $r, Rec $record)
    {
        $r->validate(['photo' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:5120']]);
        $photos = $record->photos ?? [];
        if (count($photos) >= 5) return back()->with('err', 'Maksimal 5 foto per tiket.');

        $photos[] = $r->file('photo')->store('perbaikan');
        $record->update(['photos' => $photos]);

        return back()->with('ok', 'Foto ditambahkan.');
    }

    public function photoFile(Rec $record, int $index)
    {
        $path = ($record->photos ?? [])[$index] ?? null;
        abort_unless($path && Storage::exists($path), 404);

        return Storage::response($path);
    }

    public function useItem(Request $r, Rec $record, Stock $stock)
    {
        $pid = $this->pid();
        $d = $r->validate(['rid' => ['nullable', 'string', 'max:40'], 'item_id' => ['required', Rule::exists('inventory_items', 'id')->where('property_id', $pid)->where('is_active', true)],
            'qty' => ['required', 'integer', 'min:1', 'max:1000']]);

        if (! empty($d['rid']) && InventoryMovement::where('request_id', $d['rid'])->exists()) return back()->with('ok', 'Pemakaian ini sudah tercatat.');

        try {
            DB::transaction(function () use ($record, $stock, $d, $r) {
                $fresh = $this->lockCharge($record);
                if (! $fresh->isOpen()) throw new DomainException('Tiket sudah ditutup.');
                $stock->out(InventoryItem::findOrFail($d['item_id']), (int) $d['qty'], 'Dipakai untuk ' . $record->code(), $record->room_id, $record->id, $d['rid'] ?? null, $r->user());
            });
        } catch (DomainException $e) {
            return back()->withErrors(['qty' => $e->getMessage()]);
        }

        return back()->with('ok', 'Pemakaian barang dicatat dan stok berkurang.');
    }

    private function lockCharge(Rec $record): Rec
    {
        if ($record->rental_id) Rental::lockForUpdate()->findOrFail($record->rental_id);
        $fresh = Rec::lockForUpdate()->findOrFail($record->id);
        if ($fresh->charge_deposit && DepositSettlement::where('rental_id', $fresh->rental_id)->exists()) {
            throw new DomainException('Deposit sudah diselesaikan. Biaya tiket ini tidak bisa diubah.');
        }
        return $fresh;
    }

    public function destroy(Rec $record)
    {
        $this->pid();

        if ($record->charge_deposit) return back()->withErrors(['maintenance' => 'Tiket potongan deposit harus disimpan sebagai riwayat.']);

        if (Expense::where('maintenance_record_id', $record->id)->whereNull('voided_at')->exists()) {
            return back()->withErrors(['maintenance' => 'Tiket ini masih memiliki catatan biaya aktif di Keuangan. Kosongkan biaya tiket (atur ke Rp 0) atau batalkan pengeluarannya terlebih dahulu sebelum menghapus.']);
        }

        if (InventoryMovement::where('maintenance_record_id', $record->id)->exists()) {
            return back()->withErrors(['maintenance' => 'Tiket ini memiliki riwayat pemakaian stok barang persediaan sehingga tidak dapat dihapus permanen.']);
        }

        DB::transaction(function () use ($record) {
            Expense::where('maintenance_record_id', $record->id)->update(['maintenance_record_id' => null]);

            foreach (($record->photos ?? []) as $path) {
                if ($path && Storage::exists($path)) {
                    Storage::delete($path);
                }
            }

            $record->delete();
        });

        return redirect()->route('owner.maintenance')->with('ok', 'Riwayat pemeliharaan ' . $record->code() . ' berhasil dihapus.');
    }
}