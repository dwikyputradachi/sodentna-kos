<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\PaymentAccount;
use App\Models\Property;
use App\Support\CurrentProperty;
use App\Support\Settings;
use App\Support\Whatsapp\AutoMessenger;
use App\Support\Whatsapp\BotSender;
use App\Support\Whatsapp\OwnerDigest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentSettingsController extends Controller
{
    private function property(): Property
    {
        return Property::where('is_active', true)->findOrFail(CurrentProperty::id() ?? abort(403));
    }

    public function show()
    {
        $property = $this->property();
        $pid = $property->id;

        return response()->view('owner.payment-settings', [
            'property' => $property,
            'account' => PaymentAccount::current($pid),
            'history' => PaymentAccount::where('property_id', $pid)->with('editor')->latest('id')->paginate(10),
            'master' => AutoMessenger::automaticAllowed($pid),
            'tenantAuto' => Settings::bool($pid, 'wa_auto'),
            'ownerAuto' => OwnerDigest::requested($pid),
            'ownerConfigured' => OwnerDigest::configured($pid),
            'botConfigured' => BotSender::configured(),
            'paused' => BotSender::paused(),
        ])->withHeaders(['Cache-Control' => 'private, no-store']);
    }

    public function bank(Request $request)
    {
        $property = $this->property();
        $data = $request->validate([
            'bank' => ['required', 'string', 'max:80'],
            'account' => ['required', 'string', 'regex:/^[0-9]{5,30}$/D'],
            'holder' => ['required', 'string', 'max:120'],
            'current_password' => ['required', 'current_password'],
        ], [
            'account.regex' => 'Nomor rekening harus 5–30 angka tanpa spasi.',
            'current_password.current_password' => 'Kata sandi akun Anda tidak cocok.',
            'current_password.required' => 'Masukkan kata sandi akun Anda.',
        ]);

        DB::transaction(function () use ($property, $data, $request) {
            Property::lockForUpdate()->findOrFail($property->id);
            $current = PaymentAccount::current($property->id);
            $values = ['bank' => $data['bank'], 'account' => $data['account'], 'holder' => $data['holder']];
            if ($current && $current->only(array_keys($values)) === $values) {
                return;
            }
            if ($current && ! $current->exists) {
                // Preserve the previous legacy destination before replacing it.
                $current->save();
            }
            PaymentAccount::create($values + ['property_id' => $property->id, 'changed_by' => $request->user()->id]);
        });

        return back()->with('ok', 'Rekening pembayaran tersimpan. Penghuni akan melihat rekening terbaru.');
    }

    public function notifications(Request $request)
    {
        $property = $this->property();
        $request->validate([
            'automatic' => ['required', 'boolean'],
            'tenant_auto' => ['required', 'boolean'],
            'owner_auto' => ['required', 'boolean'],
        ]);
        $pid = $property->id;

        DB::transaction(function () use ($pid, $request) {
            Property::lockForUpdate()->findOrFail($pid);
            $master = $request->boolean('automatic');
            $tenant = $request->boolean('tenant_auto');
            $owner = $request->boolean('owner_auto');
            if ($master && $tenant && (! AutoMessenger::automaticAllowed($pid) || ! Settings::bool($pid, 'wa_auto'))) {
                Settings::set($pid, 'wa_auto_since', now()->toDateTimeString());
            }

            Settings::set($pid, 'wa_automatic_allowed', $master);
            Settings::set($pid, 'wa_auto', $tenant);
            Settings::set($pid, 'wa_owner_alerts', $owner);

            if (! $master || ! $owner) {
                DB::table('owner_alerts')->where('property_id', $pid)->where('status', 'queued')
                    ->update(['status' => 'skipped', 'updated_at' => now()]);
            }
        });

        return back()->with('ok', 'Pengaturan notifikasi tersimpan. Tombol kirim manual tetap tersedia.');
    }
}
