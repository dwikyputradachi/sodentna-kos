<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\WaitingListEntry;
use App\Support\CurrentProperty;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WaitlistController extends Controller
{
    public function index()
    {
        CurrentProperty::id() ?? abort(403, 'Akun Anda belum terhubung ke properti.');

        return view('owner.waitlist', [
            'entries' => WaitingListEntry::with('type')->orderByDesc('id')->limit(200)->get(),
        ]);
    }

    public function status(Request $r, WaitingListEntry$entry)
    {
        $d =$r->validate(['status' => ['required', Rule::in(array_keys(WaitingListEntry::STATUSES))]]);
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