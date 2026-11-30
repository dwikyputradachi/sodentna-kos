<?php

namespace App\Http\Controllers\Owner;

use App\Actions\ApproveApplication;
use App\Actions\IssuePassword;
use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Rental;
use App\Models\RentalApplication as App;
use App\Models\Room;
use App\Models\RoomStatusLog;
use App\Models\Tenant;
use App\Support\CurrentProperty;
use App\Support\Whatsapp\Credentials;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ApplicationController extends Controller
{
    private function pid(): int
    {
        return CurrentProperty::id() ?? abort(403, 'Akun Anda belum terhubung ke properti.');
    }

    public function index(Request $r)
    {
        $this->pid();
        $status = $r->query('status');
        $q = App::with(['type', 'room'])->latest('id');
        if (in_array($status, array_keys(App::STATUSES), true)) $q->where('status', $status);

        return view('owner.applications', [
            'apps' => $q->limit(200)->get(), 'status' => $status,
            'counts' => App::select('status', DB::raw('count(*) as n'))->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function show(App $application)
    {
        $application->load(['type', 'tenant.user', 'room.floor']);

        // Alternatives are only used when the room the applicant picked is no longer available.
        $rooms = Room::with(['type', 'floor'])->where('status', 'available')->get()
            ->filter(fn ($r) => $r->type->capacity >= $application->occupants && ($application->mode !== 'daily' || $r->type->allows_daily))
            ->sortBy(fn ($r) => $r->code)->values();

        return view('owner.application-show', [
            'a' => $application, 'rooms' => $rooms, 'rental' => Rental::where('application_id', $application->id)->first(),
            'credentials' => session('credentials'),
        ]);
    }

    public function approve(Request $r, App $application, ApproveApplication $action)
    {
        $d = $r->validate(['room_id' => ['nullable', Rule::exists('rooms', 'id')->where('property_id', $this->pid())]]);
        $roomId = (int) ($d['room_id'] ?? $application->room_id);

        if (! $roomId) return back()->withErrors(['room_id' => 'Pilih kamar terlebih dahulu.']);

        try {
            [, $plain, $user] = $action->handle($application, $roomId, $r->user());
        } catch (DomainException $e) {
            return back()->withErrors(['room_id' => $e->getMessage()]);
        }

        return redirect()->route('owner.applications.show', $application)
            ->with('ok', $plain ? 'Pengajuan disetujui. Kamar kini Dipesan dan akun penghuni sudah dibuat: salin atau kirim kata sandinya di bawah.'
                : 'Pengajuan disetujui. Kamar kini Dipesan. Penghuni ini sudah punya akun (kata sandi lamanya tetap); pakai "Buat kata sandi baru" bila perlu.')
            ->with('credentials', $plain ? Credentials::make($user, $plain, Property::findOrFail($this->pid())->name, false) : null);
    }

    public function reject(Request $r, App $application)
    {
        $d = $r->validate(['reason' => ['required', 'string', 'max:255']]);

        $n = App::whereKey($application->id)->where('status', 'pending')
            ->update(['status' => 'rejected', 'reject_reason' => $d['reason'], 'reviewed_by' => $r->user()->id, 'reviewed_at' => now()]);

        return back()->with($n ? 'ok' : 'err', $n ? 'Pengajuan ditolak.' : 'Pengajuan ini sudah diproses.');
    }

    /** New random password for the applicant's account (also works as a reset). Shown once. */
    public function invitation(App $application)
    {
        $user = $application->tenant?->user;
        abort_unless($user, 422, 'Akun penghuni belum dibuat.');

        $plain = app(IssuePassword::class)->handle($user);

        return back()->with('ok', 'Kata sandi baru dibuat. Kata sandi lama tidak berlaku lagi.')
            ->with('credentials', Credentials::make($user, $plain, Property::findOrFail($this->pid())->name, true));
    }

    public function checkIn(App $application)
    {
        DB::transaction(function () use ($application) {
            $rental = Rental::lockForUpdate()->where('application_id', $application->id)->first();
            abort_unless($rental && $rental->status === 'reserved', 422, 'Sewa belum dapat dimulai.');

            $room = Room::lockForUpdate()->findOrFail($rental->room_id);
            $from = $room->status;
            $rental->update(['status' => 'active']);
            $room->update(['status' => 'occupied']);
            RoomStatusLog::create(['property_id' => $room->property_id, 'room_id' => $room->id, 'from_status' => $from, 'to_status' => 'occupied',
                'note' => 'Sewa dimulai (' . $application->code . ')', 'user_id' => auth()->id()]);
            Tenant::whereKey($rental->tenant_id)->update(['status' => 'active']);
        });

        return back()->with('ok', 'Sewa dimulai. Kamar kini Terisi.');
    }

    public function idDocument(App $application)
    {
        abort_unless($application->id_doc_path && Storage::exists($application->id_doc_path), 404);

        return Storage::response($application->id_doc_path);
    }

    public function idDocument2(App $application)
    {
        abort_unless($application->id_doc_2_path && Storage::exists($application->id_doc_2_path), 404);

        return Storage::response($application->id_doc_2_path);
    }

}
