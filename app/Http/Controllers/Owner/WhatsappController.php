<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\MessageLog;
use App\Models\Rental;
use App\Support\CurrentProperty;
use App\Support\Owner\Billing;
use App\Support\Settings;
use App\Support\Whatsapp\AutoMessenger;
use App\Support\Whatsapp\BotSender;
use Illuminate\Http\Request;

class WhatsappController extends Controller
{
    private function pid(): int
    {
        return CurrentProperty::id() ?? abort(403, 'Akun Anda belum terhubung ke properti.');
    }

    public function show()
    {
        $pid = $this->pid();

        // Ambil nama & nomor penghuni (termasuk alumni) untuk dicocokkan dengan log
        $tenants = \App\Models\Tenant::withoutGlobalScopes()
            ->where('property_id', $pid)
            ->whereNotNull('phone')
            ->get(['name', 'phone']);

        $tenantNames = [];
        foreach ($tenants as $t) {
            $normalized = Billing::phone((string) $t->phone);
            if ($normalized) {
                $tenantNames[$normalized] = $t->name;
            }
        }

        $activeCount = Rental::withoutGlobalScopes()
            ->where('property_id', $pid)
            ->whereIn('status', ['active', 'pending_checkout'])
            ->with(['tenant' => fn ($q) => $q->withoutGlobalScopes()])
            ->get()
            ->pluck('tenant.phone')
            ->filter()
            ->unique()
            ->count();

        return view('owner.whatsapp', [
            'configured' => BotSender::configured(),
            'enabled' => Settings::bool($pid, 'wa_auto'),
            'stages' => AutoMessenger::stages($pid),
            'activeCount' => $activeCount,
            'tenantNames' => $tenantNames,
            'logs' => MessageLog::orderByDesc('id')->limit(30)->get(),
        ]);
    }

    public function update(Request $r)
    {
        $pid = $this->pid();
        $d = $r->validate(['wa_auto' => ['nullable', 'boolean'], 'stages' => ['nullable', 'array'], 'stages.*' => ['in:reminder,due,overdue,receipt']]);
        $on = $r->boolean('wa_auto');

        if ($on && ! BotSender::configured()) {
            return back()->withErrors(['wa_auto' => 'Bot belum dikonfigurasi. Isi WA_BOT_URL dan WA_BOT_KEY di file .env terlebih dahulu.']);
        }

        // Only events after switching on are sent automatically (no flood of old receipts).
        if ($on && ! Settings::bool($pid, 'wa_auto')) Settings::set($pid, 'wa_auto_since', now()->toDateTimeString());
        Settings::set($pid, 'wa_auto', $on);
        Settings::set($pid, 'wa_stages', array_values($d['stages'] ?? []));

        return back()->with('ok', $on ? 'Pengiriman otomatis diaktifkan.' : 'Pengiriman otomatis dimatikan. Tombol manual tetap bisa dipakai.');
    }

    public function test(Request $r, BotSender $bot)
    {
        $pid = $this->pid();
        $r->merge(['phone' => preg_replace('/[\s\-\.]/', '', (string) $r->input('phone'))]);
        $d = $r->validate(['phone' => ['required', 'regex:/^(\+?62|0)8[0-9]{8,12}$/']]);

        $phone = Billing::phone($d['phone']);
        $body = 'Tes dari Sodentna: pengiriman WhatsApp otomatis berfungsi.';
        $res = $bot->send($phone, $body);

        MessageLog::create([
            'property_id' => $pid,
            'kind' => 'test',
            'channel' => 'whatsapp_bot',
            'status' => $res->ok ? 'sent' : 'failed',
            'to_phone' => $phone,
            'body' => $body,
            'error' => $res->error,
            'user_id' => $r->user()->id,
        ]);

        return back()->with($res->ok ? 'ok' : 'err', $res->ok ? 'Pesan uji terkirim ke ' . $phone . '. Cek WhatsApp di nomor itu.' : 'Pesan uji gagal: ' . $res->error);
    }

    public function broadcast(Request $r, BotSender $bot)
    {
        $pid = $this->pid();

        if (! BotSender::configured()) {
            return back()->with('err', 'Bot WhatsApp belum dikonfigurasi.');
        }

        $d = $r->validate([
            'title' => ['nullable', 'string', 'max:100'],
            'message' => ['required', 'string', 'max:1500'],
        ], [
            'message.required' => 'Isi pengumuman wajib diisi.',
        ]);

        $phones = Rental::withoutGlobalScopes()
            ->where('property_id', $pid)
            ->whereIn('status', ['active', 'pending_checkout'])
            ->with(['tenant' => fn ($q) => $q->withoutGlobalScopes()])
            ->get()
            ->pluck('tenant.phone')
            ->filter()
            ->map(fn ($p) => Billing::phone((string) $p))
            ->unique()
            ->values();

        if ($phones->isEmpty()) {
            return back()->with('err', 'Tidak ada nomor WhatsApp penghuni aktif yang ditemukan.');
        }

        $body = ($d['title'] ? "*{$d['title']}*\n\n" : '') . trim($d['message']);
        $sent = 0;
        $failed = 0;

        foreach ($phones as $idx => $phone) {
            $res = $bot->send($phone, $body);

            MessageLog::create([
                'property_id' => $pid,
                'kind' => 'broadcast',
                'channel' => 'whatsapp_bot',
                'status' => $res->ok ? 'sent' : 'failed',
                'to_phone' => $phone,
                'body' => $body,
                'error' => $res->error,
                'user_id' => $r->user()->id,
            ]);

            if ($res->ok) {
                $sent++;
            } else {
                $failed++;
            }

            // Jeda singkat antar pesan biar aman dari rate-limit WA
            if ($idx < $phones->count() - 1) {
                sleep(2);
            }
        }

        $msg = "Pengumuman berhasil dikirim ke {$sent} penghuni aktif." . ($failed > 0 ? " ({$failed} gagal)" : '');

        return back()
            ->with('popup_title', 'Pengumuman Terkirim')
            ->with($sent > 0 ? 'ok' : 'err', $msg);
    }
}