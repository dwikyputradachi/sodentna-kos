<?php

namespace App\Http\Controllers\Tenant;

use App\Actions\CreateMaintenanceRecord;
use App\Http\Controllers\Controller;
use App\Models\MaintenanceRecord;
use App\Models\Rental;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** A tenant sees and files requests only for their own rental(s). */
class MaintenanceRequestController extends Controller
{
    private function tenant(): ?Tenant
    {
        return Tenant::where('user_id', auth()->id())->latest('id')->first();
    }

    private function current(Tenant $t): ?Rental
    {
        return Rental::with('room')->where('tenant_id', $t->id)->whereIn('status', ['active', 'pending_checkout'])->latest('id')->first();
    }

    public function index()
    {
        $t = $this->tenant();
        if (! $t) return view('tenant.empty');

        return view('tenant.maintenance', [
            'tenant' => $t, 'rental' => $this->current($t), 'categories' => MaintenanceRecord::CATEGORIES, 'rid' => (string) Str::uuid(),
            'records' => MaintenanceRecord::with(['movements', 'rental.depositSettlement'])->whereIn('rental_id', Rental::where('tenant_id', $t->id)->pluck('id'))->orderByDesc('id')->get(),
        ]);
    }

    public function store(Request $r, CreateMaintenanceRecord $action)
    {
        $t = $this->tenant() ?? abort(404);
        $rental = $this->current($t);
        if (! $rental) return back()->withErrors(['title' => 'Permintaan hanya dapat dibuat saat Anda memiliki sewa aktif.']);

        $d = $r->validate(['rid' => ['nullable', 'string', 'max:40'], 'title' => ['required', 'string', 'max:120'], 'category' => ['required', Rule::in(MaintenanceRecord::CATEGORIES)],
            'description' => ['required', 'string', 'max:1000'], 'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120']]);

        if (! empty($d['rid']) && MaintenanceRecord::where('request_id', $d['rid'])->exists()) return back()->with('ok', 'Permintaan ini sudah terkirim.');

        $action->handle(['request_id' => $d['rid'] ?? null, 'room_id' => $rental->room_id, 'title' => $d['title'], 'category' => $d['category'], 'description' => $d['description'],
            'severity' => 'medium', 'photos' => $r->file('photo') ? [$r->file('photo')->store('perbaikan')] : null], $r->user(), 'tenant');

        return back()->with('ok', 'Permintaan terkirim. Pengelola akan menindaklanjuti.');
    }
}
