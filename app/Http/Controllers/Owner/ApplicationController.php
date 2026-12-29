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
use App\Support\Whatsapp\AutoMessenger;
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
        $q = App::with(['type', 'room', 'handoverInvitation'])->latest('id');
        if (in_array($status, array_keys(App::STATUSES), true)) $q->where('status', $status);

        return view('owner.applications', [
            'apps' => $q->limit(200)->get(), 'status' => $status,
            'counts' => App::select('status', DB::raw('count(*) as n'))->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function show(App $application)
    {
        $application->load(['type', 'tenant.user', 'room.floor', 'handoverInvitation']);

        $rooms = Room::with(['type', 'floor'])->where('status', 'available')->get()
            ->filter(fn ($r) => $r->type->capacity >= $application->occupants && ($application->mode !== 'daily' || $r->type->allows_daily))
            ->sortBy(fn ($r) => $r->code)->values();

        return view('owner.application-show', [
            'a' => $application, 'rooms' => $rooms, 'rental' => Rental::where('application_id', $application->id)->first(),
            'credentials' => session('credentials'),
        ]);
    }

    public function approve(Request $r, App $application, ApproveApplication $action, AutoMessenger $messenger)
    {
        $pid = $this->pid();
        $d = $r->validate(['room_id' => ['nullable', Rule::exists('rooms', 'id')->where('property_id', $pid)]]);
        $roomId = (int) ($d['room_id'] ?? $application->room_id);

        $handover = (bool) $application->handover_invitation_id;
        if ($handover) {
            $r->validate(['confirm_handover' => ['accepted']]);
        }

        if (! $roomId) return back()->withErrors(['room_id' => 'Pilih kamar terlebih dahulu.']);

        try {
            if ($handover) {
                [$rental, $plain, $user] = app(\App\Actions\ApproveHandoverApplication::class)->handle($application, $r->user());
            } else {
                [$rental, $plain, $user] = $action->handle($application, $roomId, $r->user());
            }
        } catch (DomainException $e) {
            return back()->withErrors(['room_id' => $e->getMessage()]);
        }

        if ($handover && !$plain) {
            return redirect()->route('owner.applications.show', $application)
                ->with('ok', 'Pengalihan disetujui. Penghuni aktif dan dapat memakai akun miliknya yang sudah ada.');
        }
        $isReset = false;
        if (! $plain) {
            $plain = app(IssuePassword::class)->handle($user);
            $isReset = true;
        }

        $propertyName = Property::findOrFail($pid)->name;
        $creds = Credentials::make($user, $plain, $propertyName, $isReset);

        $queryText = [];
        parse_str((string) parse_url($creds['wa'] ?? '', PHP_URL_QUERY), $queryText);
        $waMessage = $queryText['text']
            ?? "Halo {$application->name}, pengajuan sewa kamar Anda di {$propertyName} telah disetujui.\n\nAkun portal penghuni:\nNama pengguna: {$creds['username']}\nKata sandi: {$creds['password']}\n\nSilakan masuk untuk melihat tagihan & kuitansi. Terima kasih.";

        $creds['bot_sent'] = $messenger->credentialsFor(
            $pid,
            (int) $rental->tenant_id,
            (string) $application->phone,
            $waMessage
        );

        return redirect()->route('owner.applications.show', $application)
            ->with('ok', $handover
                ? ($creds['bot_sent'] === true ? 'Pengalihan disetujui. Akun baru dikirim via WhatsApp.' : 'Pengalihan disetujui. Akun baru siap disalin atau dikirim via WhatsApp.')
                : ($creds['bot_sent'] === true
                ? 'Pengajuan disetujui. Kamar kini Dipesan dan detail akun otomatis dikirim ke WhatsApp penghuni.'
                : 'Pengajuan disetujui. Kamar kini Dipesan dan akun penghuni sudah dibuat: salin atau kirim kata sandinya di bawah.'))
            ->with('credentials', $creds);
    }

    public function reject(Request $r, App $application)
    {
        $d = $r->validate(['reason' => ['required', 'string', 'max:255']]);

        $n = App::whereKey($application->id)->where('status', 'pending')
            ->update(['status' => 'rejected', 'reject_reason' => $d['reason'], 'reviewed_by' => $r->user()->id, 'reviewed_at' => now()]);

        return back()->with($n ? 'ok' : 'err', $n ? 'Pengajuan ditolak.' : 'Pengajuan ini sudah diproses.');
    }

    public function invitation(App $application, AutoMessenger $messenger)
    {
        $pid = $this->pid();
        $user = $application->tenant?->user;
        abort_unless($user, 422, 'Akun penghuni belum dibuat.');

        $propertyName = Property::findOrFail($pid)->name;
        $plain = app(IssuePassword::class)->handle($user);
        $creds = Credentials::make($user, $plain, $propertyName, true);

        $queryText = [];
        parse_str((string) parse_url($creds['wa'] ?? '', PHP_URL_QUERY), $queryText);
        $waMessage = $queryText['text']
            ?? "Halo {$application->tenant->name}, kata sandi baru portal penghuni {$propertyName} Anda:\n\nNama pengguna: {$creds['username']}\nKata sandi: {$creds['password']}\n\nKata sandi lama sudah tidak berlaku. Terima kasih.";

        $creds['bot_sent'] = $messenger->credentialsFor($pid, $application->tenant->id, (string) $application->tenant->phone, $waMessage);

        return back()->with('ok', $creds['bot_sent'] === true
            ? 'Kata sandi baru dibuat dan otomatis dikirim ke WhatsApp penghuni.'
            : 'Kata sandi baru dibuat. Kata sandi lama tidak berlaku lagi.')
            ->with('credentials', $creds);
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

    public function destroy(App $application)
    {
        $this->pid();

        if ($application->handover_invitation_id) {
            return back()->withErrors(['app' => 'Formulir pengalihan disimpan sebagai riwayat.']);
        }
        if (Rental::where('application_id', $application->id)->whereIn('status', ['reserved', 'active'])->exists()) {
            return back()->withErrors(['app' => 'Pengajuan ini sedang memiliki sewa aktif/dipesan. Akhiri sewa terlebih dahulu sebelum menghapus riwayat pengajuan.']);
        }

        DB::transaction(function () use ($application) {
            Rental::where('application_id', $application->id)->update(['application_id' => null]);

            foreach ([$application->id_doc_path, $application->id_doc_2_path] as $path) {
                if ($path && Storage::exists($path)) {
                    Storage::delete($path);
                }
            }

            $application->delete();
        });

        return redirect()->route('owner.applications')->with('ok', 'Riwayat pengajuan ' . $application->code . ' berhasil dihapus.');
    }
}