<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Floor;
use App\Models\HandoverInvitation;
use App\Models\Rental;
use App\Models\Property;
use App\Models\RentalApplication as App;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Kos\Rules;
use App\Support\Kos\Terbilang;
use App\Support\Owner\Billing;
use App\Support\Settings;
use App\Support\Site\Plans;
use App\Support\SiteProperty;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ApplicationController extends Controller
{
    /** Floors with rooms + the pricing/eligibility data the form needs. Status only, never tenant data. */
    private function floors(Property $p): array
    {
        return Floor::withoutGlobalScopes()->where('property_id', $p->id)->orderBy('sort_order')->get()->map(fn ($f) => [
            'name' => $f->name,
            'rooms' => Room::withoutGlobalScopes()->with(['type' => fn ($q) => $q->withoutGlobalScopes()])->where('floor_id', $f->id)->orderBy('code')->get()
                ->map(fn ($r) => [
                    'id' => $r->id, 'code' => $r->code, 'available' => $r->status === 'available', 'statusLabel' => $r->statusLabel(),
                    'cap' => (int) $r->type->capacity, 'rate_one' => (int) $r->type->rate_one, 'rate_two' => $r->type->rate_two ? (int) $r->type->rate_two : null,
                    'allows_daily' => (bool) $r->type->allows_daily, 'daily_rate' => $r->type->daily_rate ? (int) $r->type->daily_rate : null,
                    'deposit' => (int) $r->type->deposit_amount, 'type' => $r->type->name,
                ])->all(),
        ])->all();
    }

    private function openInvitation(int $id, bool $lock = false): HandoverInvitation
    {
        $query = HandoverInvitation::withoutGlobalScopes();
        if ($lock) $query->lockForUpdate();
        $invite = $query->findOrFail($id);
        $lease = Rental::withoutGlobalScopes()->findOrFail($invite->rental_id);
        abort_unless(!$invite->revoked_at && $invite->expires_at->isFuture() && !$invite->application()->withoutGlobalScopes()->exists()
            && Property::whereKey($invite->property_id)->where('is_active', true)->exists()
            && $invite->matches($lease), 410, 'Tautan sudah digunakan, dibatalkan, atau data sewa berubah. Hubungi pengelola.');

        return $invite;
    }

    public function create(Request $r, ?int $invitation = null)
    {
        $invite = $invitation === null ? null : $this->openInvitation($invitation);
        $p = $invite ? Property::findOrFail($invite->property_id) : SiteProperty::find();
        $plans = Plans::for($p);
        $floors = $p ? $this->floors($p) : [];
        $rooms = collect($floors)->pluck('rooms')->flatten(1)->keyBy('id');

        $selRoom = (int) $r->query('kamar');
        if (! ($rooms[$selRoom]['available'] ?? false)) $selRoom = null;

        $sel = $r->query('paket');
        if (! isset($plans[$sel]) || ! $plans[$sel]['available']) {
            $sel = collect($plans)->first(fn ($x) => $x['available'])['key'] ?? 'one';
        }

        if ($invite) {
            $selRoom = $invite->room_id;
            $sel = (int) $invite->occupants === 2 ? 'two' : 'one';
            $rm = $rooms->get($selRoom);
            abort_unless($rm, 410);
            $rm['available'] = true; // Only this signed form; the public room remains occupied.
            $rm['rate_one'] = $rm['rate_two'] = (int) $invite->rate;
            $rm['deposit'] = (int) $invite->deposit_amount;
            $rooms = collect([$selRoom => $rm]);
            $floors = [];
        }
        // All plans use the new 19 rules.
        $dep = fn ($pl) => Terbilang::money((int) ($pl['deposit'] ?? $plans['one']['deposit'] ?? 0));
        $rulesByPlan = ['one' => Rules::forOccupants(1, $dep($plans['one'])), 'two' => Rules::forOccupants(2, $dep($plans['two'])), 'daily' => Rules::forOccupants(1, $dep($plans['daily']))];

        if ($invite) {
            $rulesByPlan[$sel] = Rules::forOccupants((int) $invite->occupants, Terbilang::money((int) $invite->deposit_amount));
        }

        $view = view('site.apply', [
            'invite' => $invite,
            'rulesByPlan' => $rulesByPlan, 'pledge' => Rules::PLEDGE, 'emergency' => $p ? Settings::get($p->id, 'emergency_phone', '081364449270') : '081364449270',
            'plans' => $plans, 'sel' => $sel, 'floors' => $floors, 'rooms' => $rooms, 'selRoom' => $selRoom,
            'any' => $rooms->contains('available', true),
        ]);
        return $invite ? response($view)->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer') : $view;
    }

    public function store(Request $r, ?int $invitation = null)
    {
        $invite = $invitation === null ? null : $this->openInvitation($invitation);
        $p = $invite ? Property::findOrFail($invite->property_id) : SiteProperty::get();
        if ($invite) {
            // Fixed terms come from the invitation, never hidden form values.
            $r->merge(['room_id' => $invite->room_id, 'plan' => (int) $invite->occupants === 2 ? 'two' : 'one',
                'start_date' => $invite->handed_over_on->toDateString()]);
        }
        $plans = Plans::for($p);
        $key = (string) $r->input('plan');

        if (! isset($plans[$key])) {
            return back()->withInput()->withErrors(['plan' => 'Pilihan sewa tidak valid.']);
        }

        $pl = $plans[$key];
        $monthly = $pl['mode'] === 'monthly';
        $two = $key === 'two';
        $today = Carbon::today('Asia/Jakarta')->toDateString();
        $phoneRule = 'regex:/^(\+?62|0)8[0-9]{8,12}$/';
        $strip = fn ($v) => preg_replace('/[\s\-\.]/', '', (string) $v);
        $r->merge(['phone' => $strip($r->input('phone')), 'emergency_phone' => $strip($r->input('emergency_phone'))]);

        $rules = [
            'plan' => ['required', 'in:one,two,daily'],
            'room_id' => ['required', Rule::exists('rooms', 'id')->where('property_id', $p->id)],
            'start_date' => $invite ? ['required', 'date_format:Y-m-d'] : ['required', 'date', 'after_or_equal:' . $today],
            'payment_method' => ['required', 'in:transfer,cash'],
            'name' => ['required', 'string', 'max:100'],
            'id_number' => ['required', 'regex:/^[A-Za-z0-9]{6,30}$/'],
            'phone' => ['required', $phoneRule],
            'address' => ['required', 'string', 'max:500'],
            'emergency_name' => ['required', 'string', 'max:100'],
            'emergency_relation' => ['required', 'string', 'max:50'],
            'emergency_phone' => ['required', $phoneRule],
            'id_doc' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'consent' => ['accepted'],
            'signature' => ['required', 'string'],
        ];

        if ($invite) $rules['handover_consent'] = ['accepted'];

        if ($monthly) {
            $rules += [
                'birth_place' => ['required', 'string', 'max:80'],
                'birth_date' => ['required', 'date', 'before:today'],
                'religion' => ['nullable', 'string', 'max:30'],
                'job_choice' => ['required', 'in:Mahasiswa,Karyawan,Lainnya'],
                'job_other' => ['nullable', 'required_if:job_choice,Lainnya', 'string', 'max:80'],
                'institution' => ['required', 'string', 'max:120'],
                'emergency_address' => ['required', 'string', 'max:500'],
            ];
        } else {
            $rules += ['end_date' => ['required', 'date', 'after:start_date'], 'emergency_address' => ['nullable', 'string', 'max:500']];
        }

        if ($two) {
            $rules += [
                'name_2' => ['required', 'string', 'max:100'],
                'id_doc_2' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            ];
        }

        $messages = [
            'room_id.required' => 'Nomor kamar belum dipilih. Silakan klik salah satu kamar yang tersedia.',
            'room_id.exists' => 'Kamar yang dipilih tidak ditemukan.',
            'start_date.required' => 'Tanggal mulai masuk kos wajib diisi.',
            'start_date.after_or_equal' => 'Tanggal mulai masuk kos tidak boleh sebelum hari ini.',
            'end_date.required' => 'Tanggal keluar (selesai sewa harian) wajib diisi.',
            'end_date.after' => 'Tanggal keluar harus setelah tanggal mulai masuk.',
            'payment_method.required' => 'Metode pembayaran belum dipilih (Transfer atau Tunai).',
            'name.required' => 'Nama lengkap penghuni wajib diisi sesuai KTP.',
            'name_2.required' => 'Nama lengkap penghuni ke-2 wajib diisi untuk paket 2 orang.',
            'id_number.required' => 'Nomor KTP / identitas (NIK) wajib diisi.',
            'id_number.regex' => 'Nomor KTP / identitas harus berupa 6–30 karakter huruf/angka tanpa spasi atau simbol (contoh: 2171012345670001).',
            'phone.required' => 'Nomor WhatsApp aktif wajib diisi.',
            'phone.regex' => 'Nomor WhatsApp tidak dikenali. Gunakan nomor HP Indonesia berawalan 08 atau +62 dengan panjang 10–14 digit (contoh: 081234567890).',
            'address.required' => 'Alamat asal sesuai KTP wajib diisi.',
            'birth_place.required' => 'Tempat lahir wajib diisi.',
            'birth_date.required' => 'Tanggal lahir wajib diisi.',
            'birth_date.before' => 'Tanggal lahir tidak valid (harus sebelum hari ini).',
            'job_choice.required' => 'Status pekerjaan wajib dipilih (Mahasiswa, Karyawan, atau Lainnya).',
            'job_other.required_if' => 'Tuliskan keterangan pekerjaan pada kolom yang tersedia.',
            'institution.required' => 'Nama kampus, sekolah, atau perusahaan wajib diisi.',
            'emergency_name.required' => 'Nama kontak darurat (orang tua / wali) wajib diisi.',
            'emergency_relation.required' => 'Hubungan dengan kontak darurat wajib diisi (contoh: Ibu, Ayah, Kakak).',
            'emergency_phone.required' => 'Nomor HP / WhatsApp kontak darurat wajib diisi.',
            'emergency_phone.regex' => 'Nomor HP / WhatsApp kontak darurat tidak dikenali. Gunakan nomor HP Indonesia berawalan 08 atau +62 dengan panjang 10–14 digit (contoh: 081234567890).',
            'emergency_address.required' => 'Alamat kontak darurat wajib diisi.',
            'id_doc.required' => 'Foto KTP / kartu identitas wajib diunggah.',
            'id_doc.mimes' => 'File KTP harus berformat JPG, JPEG, PNG, atau PDF.',
            'id_doc.max' => 'Ukuran file KTP maksimal 5 MB.',
            'id_doc_2.mimes' => 'File KTP penghuni ke-2 harus berformat JPG, JPEG, PNG, atau PDF.',
            'id_doc_2.max' => 'Ukuran file KTP penghuni ke-2 maksimal 5 MB.',
            'consent.accepted' => 'Anda harus mencentang persetujuan tata tertib kos terlebih dahulu.',
            'signature.required' => 'Tanda tangan digital belum diisi. Silakan tanda tangan pada kotak yang disediakan.',
        ];

        $d = $r->validate($rules, $messages);

        // The applicant chooses the room, so check it again on the server: available and suitable for the plan.
        $room = Room::withoutGlobalScopes()->with(['type' => fn ($q) => $q->withoutGlobalScopes()])->findOrFail($d['room_id']);
        $t = $room->type;
        if (!$invite && $room->status !== 'available') {
            return back()->withInput()->withErrors(['room_id' => 'Kamar ' . $room->code . ' sudah tidak tersedia. Silakan pilih kamar lain.']);
        }
        if ($pl['occupants'] > $t->capacity) {
            return back()->withInput()->withErrors(['room_id' => 'Kamar ' . $room->code . ' hanya untuk ' . $t->capacity . ' orang.']);
        }
        if (! $monthly && (! $t->allows_daily || ! $t->daily_rate)) {
            return back()->withInput()->withErrors(['room_id' => 'Kamar ' . $room->code . ' tidak tersedia untuk sewa harian.']);
        }

        // The drawn signature must be a real PNG; it is stored privately together with the exact rules text that was shown.
        $sig = $d['signature'];
        $bin = preg_match('#^data:image/png;base64,([A-Za-z0-9+/=]+)$#', $sig, $m) && strlen($sig) <= 400000 ? base64_decode($m[1], true) : false;
        if (! $bin || ! str_starts_with($bin, "\x89PNG") || ! @getimagesizefromstring($bin)) {
            return back()->withInput()->withErrors(['signature' => 'Tanda tangan tidak valid. Silakan tanda tangani ulang.']);
        }
        $rules = Rules::forOccupants($pl['occupants'], Terbilang::money((int) ($invite?->deposit_amount ?? $t->deposit_amount)));

        $phoneN = Billing::phone($d['phone']);

        if ($invite && $phoneN !== $invite->phone) {
            return back()->withInput()->withErrors(['phone' => 'Gunakan nomor WhatsApp yang didaftarkan oleh pengelola untuk tautan ini.']);
        }

        [$app, $existing] = DB::transaction(function () use ($invite, $p, $phoneN, $room, $pl, $d, $monthly, $two, $r, $bin, $rules) {
            if ($invite) $this->openInvitation($invite->id, true);
            // A signed link is single-use; ordinary applications keep their original duplicate check.
            $app = $invite ? null : App::withoutGlobalScopes()->where('property_id', $p->id)->where('phone', $phoneN)
                ->where('room_id', $room->id)->whereNull('handover_invitation_id')->where('status', 'pending')->first();
            $existing = (bool) $app;

            $app ??= App::create([
            'handover_invitation_id' => $invite?->id,
            'property_id' => $p->id, 'code' => $this->newCode(), 'room_id' => $room->id, 'room_type_id' => $room->room_type_id,
            'mode' => $pl['mode'], 'occupants' => $pl['occupants'],
            'start_date' => $d['start_date'], 'end_date' => $monthly ? null : $d['end_date'], 'payment_method' => $d['payment_method'],
            'name' => $d['name'], 'name_2' => $two ? $d['name_2'] : null, 'phone' => $phoneN, 'address' => $d['address'], 'id_number' => $d['id_number'],
            'birth_place' => $d['birth_place'] ?? null, 'birth_date' => $d['birth_date'] ?? null, 'religion' => $d['religion'] ?? null,
            'job' => $monthly ? ($d['job_choice'] === 'Lainnya' ? $d['job_other'] : $d['job_choice']) : null, 'institution' => $d['institution'] ?? null,
            'emergency_name' => $d['emergency_name'], 'emergency_relation' => $d['emergency_relation'],
            'emergency_phone' => Billing::phone($d['emergency_phone']), 'emergency_address' => $d['emergency_address'] ?? null,
            'id_doc_path' => $r->file('id_doc')->store('identitas'), // private disk, random safe filename
            'id_doc_2_path' => $two && $r->hasFile('id_doc_2') ? $r->file('id_doc_2')->store('identitas') : null,
            'signature_path' => $this->storeSignature($bin), 'rules_text' => json_encode($rules, JSON_UNESCAPED_UNICODE), 'consent_ip' => $r->ip(), 'consent_ua' => Str::limit((string) $r->userAgent(), 250, ''),
            'consented_at' => now(), 'status' => 'pending',
            ]);
            return [$app, $existing];
        }, 3);

        return redirect()->route('site.apply')->with('done', [
            'code' => $app->code, 'existing' => $existing, 'last4' => substr($phoneN, -4), 'phone' => $phoneN, 'plan' => ($invite ? 'Pengganti penghuni' : $pl['label']) . ' · Kamar ' . $room->code,
        ]);
    }

    public function status()
    {
        return view('site.status', ['result' => null]);
    }

    public function check(Request $r)
    {
        $d = $r->validate(
            ['code' => ['required', 'string', 'max:20'], 'last4' => ['required', 'digits:4']],
            [
                'code.required' => 'Kode pengajuan wajib diisi (contoh: SDN-12345).',
                'last4.required' => '4 digit terakhir nomor WhatsApp wajib diisi.',
                'last4.digits' => 'Masukkan tepat 4 digit terakhir nomor WhatsApp yang didaftarkan.',
            ]
        );
        $app = App::withoutGlobalScopes()->where('code', Str::upper(trim($d['code'])))->first();

        // Same generic answer whether the code or the digits are wrong: no enumeration.
        if (! $app || ! str_ends_with($app->phone, $d['last4'])) {
            return view('site.status', ['result' => false]);
        }

        $room = $app->room_id ? Room::withoutGlobalScopes()->find($app->room_id) : null;

        return view('site.status', ['result' => ['code' => $app->code, 'status' => $app->status, 'reason' => $app->reject_reason, 'room' => $room?->code]]);
    }

    private function storeSignature(string $png): string
    {
        $path = 'tanda-tangan/' . Str::random(40) . '.png';
        Storage::put($path, $png);

        return $path;
    }

    private function newCode(): string
    {
        do {
            $code = 'SDN-' . random_int(10000, 99999);
        } while (App::withoutGlobalScopes()->where('code', $code)->exists());

        return $code;
    }
}