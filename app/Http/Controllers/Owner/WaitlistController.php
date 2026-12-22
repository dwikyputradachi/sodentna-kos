<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\WaitingListEntry;
use App\Support\CurrentProperty;
use App\Support\Owner\Billing;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WaitlistController extends Controller
{
    public function index()
    {
        CurrentProperty::id() ?? abort(403, 'Akun Anda belum terhubung ke properti.');

        $entries = WaitingListEntry::with('type')->orderByDesc('id')->limit(200)->get()->sortBy('id');
        // Position is per room type. Include older waiting entries outside this page.
        $positions = WaitingListEntry::where('status', 'waiting')->where('id', '<', $entries->first()?->id ?? 0)
            ->selectRaw('room_type_id, count(*) as n')->groupBy('room_type_id')->pluck('n', 'room_type_id')->all();
        $rows = $entries->map(function (WaitingListEntry $entry) use (&$positions) {
            $key = $entry->room_type_id ?? '';
            $pos = null;
            if ($entry->status === 'waiting') {
                $pos = $positions[$key] = ($positions[$key] ?? 0) + 1;
            }
            $message = 'Halo '.$entry->name.', kami dari Kos Sodentna. Apakah Anda masih berminat menyewa kamar?';

            return [
                'e' => $entry,
                'pos' => $pos,
                'wa' => 'https://wa.me/'.Billing::phone($entry->phone).'?text='.rawurlencode($message),
            ];
        });

        return view('owner.waitlist', compact('entries', 'rows'));
    }

    public function status(Request $r, WaitingListEntry $entry)
    {
        $d = $r->validate(['status' => ['required', Rule::in(array_keys(WaitingListEntry::STATUSES))]]);
        $entry->update($d);

        return back()->with('ok', 'Status daftar tunggu diperbarui.');
    }

    public function destroy(WaitingListEntry $entry)
    {
        CurrentProperty::id() ?? abort(403, 'Akun Anda belum terhubung ke properti.');
        $entry->delete();

        return back()->with('ok', 'Data daftar tunggu berhasil dihapus.');
    }
}