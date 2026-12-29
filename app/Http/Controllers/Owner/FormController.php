<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\RentalApplication as App;
use App\Models\Rental;
use App\Models\Tenant;
use App\Support\CurrentProperty;
use App\Support\Finance\PdfDocument;
use App\Support\Kos\Rules;
use App\Support\Kos\Signature;
use App\Support\Kos\Terbilang;
use App\Support\Owner\Fmt;
use App\Support\Settings;
use App\Support\Whatsapp\Credentials;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** The printable registration form (same layout as the owner's paper form) + the owner's form settings. */
class FormController extends Controller
{
    private function pid(): int
    {
        return CurrentProperty::id() ?? abort(403, 'Akun Anda belum terhubung ke properti.');
    }

    public function settings()
    {
        $pid = $this->pid();

        return view('owner.form-settings', [
            'ownerName' => Settings::get($pid, 'owner_name', 'Pengelola'),
            'emergency' => Settings::get($pid, 'emergency_phone', '081364449270'), 'signature' => Signature::dataUri(Settings::get($pid, 'owner_signature')),
        ]);
    }

    public function save(Request $r)
    {
        $pid = $this->pid();
        $r->merge(['emergency_phone' => preg_replace('/[\s\-\.]/', '', (string) $r->input('emergency_phone'))]);
        $d = $r->validate(['owner_name' => ['required', 'string', 'max:80'], 'emergency_phone' => ['nullable', 'regex:/^(\+?62|0)8[0-9]{8,12}$/'],
            'signature' => ['nullable', 'string'], 'remove_signature' => ['nullable', 'boolean']]);

        Settings::set($pid, 'owner_name', $d['owner_name']);
        Settings::set($pid, 'emergency_phone', $d['emergency_phone'] ?: '081364449270');

        if (! empty($d['signature'])) {
            $bin = Signature::decode($d['signature']);
            if (! $bin) return back()->withErrors(['signature' => 'Tanda tangan tidak valid. Silakan tanda tangani ulang.'])->withInput();
            Settings::set($pid, 'owner_signature', Signature::store($bin));
        } elseif ($r->boolean('remove_signature')) {
            Settings::set($pid, 'owner_signature', '');
        }

        return back()->with('ok', 'Pengaturan formulir disimpan.');
    }

    public function application(Request $request, App $application)
    {
        $application->load(['type', 'room']);

        $data = ['f' => $this->fromApplication($application)];
        if ($request->boolean('unduh')) {
            return PdfDocument::download('owner.application-form-pdf', $data, 'Formulir-'.substr(PdfDocument::filename($data['f']['names'][0] ?? 'Penghuni'), 0, 45).'-Kamar-'.($data['f']['room'] ?? 'Belum-Ditetapkan'));
        }
        return view('owner.application-form', $data);
    }

    /** The tenant's file: the signed application when there is one, otherwise a form pre-filled from their record (for a handwritten signature). */
    public function tenant(Request $request, Tenant $tenant)
    {
        $app = App::with(['type', 'room'])->where('tenant_id', $tenant->id)->where('status', 'approved')->latest('id')->first();

        $data = ['f' => $app ? $this->fromApplication($app) : $this->fromTenant($tenant)];
        if ($request->boolean('unduh')) {
            return PdfDocument::download('owner.application-form-pdf', $data, 'Formulir-'.substr(PdfDocument::filename($tenant->name), 0, 45).'-Kamar-'.($data['f']['room'] ?? 'Belum-Ditetapkan'));
        }
        return view('owner.application-form', $data);
    }

    private function base(int $pid): array
    {
        $p = Property::findOrFail($pid);

        return ['property' => $p->name, 'address' => $p->address, 'ownerName' => Settings::get($pid, 'owner_name', 'Pengelola'),
            'emergencyPhone' => Settings::get($pid, 'emergency_phone', '081364449270'), 'pledge' => Rules::PLEDGE, 'city' => 'Batam'];
    }

    private function job(?string $job): array
    {
        $job = (string) $job;

        return ['mahasiswa' => $job === 'Mahasiswa', 'karyawan' => $job === 'Karyawan', 'other' => ! in_array($job, ['', 'Mahasiswa', 'Karyawan'], true) ? $job : '', 'otherChecked' => ! in_array($job, ['', 'Mahasiswa', 'Karyawan'], true)];
    }

    private function fromApplication(App $a): array
    {
        $pid = $this->pid();
        $rental = Rental::where('application_id', $a->id)->first();
        $invite = $a->handoverInvitation;
        $daily = $a->mode === 'daily';
        $rate = $invite ? (int) $invite->rate : ($rental ? (int) $rental->rate : ($daily ? (int) $a->type->daily_rate : $a->type->monthlyRate($a->occupants)));
        $deposit = (int) ($invite?->deposit_amount ?? $rental->deposit_amount ?? $a->type->deposit_amount);
        $approved = $a->status === 'approved';

        return $this->base($pid) + [
            'handover' => $invite ? [
                'predecessor' => $invite->predecessor_name, 'date' => Fmt::date($invite->handed_over_on),
                'next' => Fmt::date($invite->next_due_date), 'deposit' => Fmt::rp($invite->deposit_amount),
                'rate' => Fmt::rp($invite->rate), 'status' => $a->statusLabel(),
                'approvedOn' => $approved ? Fmt::date($a->reviewed_at?->copy()->timezone('Asia/Jakarta')) : null,
            ] : null,
            'blank' => false, 'names' => array_values(array_filter([$a->name, $a->name_2])), 'birthPlace' => $a->birth_place,
            'birthDate' => $a->birth_date ? Fmt::date($a->birth_date, 'j F Y') : null, 'originAddress' => $a->address, 'idNumber' => $a->id_number,
            'phone' => Credentials::username((string) $a->phone), 'religion' => $a->religion, 'job' => $this->job($a->job), 'institution' => $a->institution,
            'emergency' => ['name' => $a->emergency_name, 'relation' => $a->emergency_relation, 'phone' => Credentials::username((string) $a->emergency_phone), 'address' => $a->emergency_address],
            'room' => $a->room?->code, 'start' => Fmt::date($a->start_date, 'j F Y'), 'end' => $daily && $a->end_date ? Fmt::date($a->end_date, 'j F Y') : null,
            'rate' => 'Rp ' . number_format($rate, 0, ',', '.') . ($daily ? ' per hari' : ''), 'deposit' => Terbilang::money($deposit), 'mode' => $a->mode,
            'payment' => $a->payment_method, 'rules' => json_decode((string) $a->rules_text, true) ?: Rules::forOccupants($a->occupants, Terbilang::money($deposit)),
            'date' => Fmt::date($a->consented_at->copy()->timezone('Asia/Jakarta'), 'j F Y'), 'signature' => Signature::dataUri($a->signature_path),
            'ownerSignature' => $approved ? Signature::dataUri(Settings::get($pid, 'owner_signature')) : null,
            'consent' => $a->consented_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB · IP ' . ($a->consent_ip ?: '—'), 'code' => $a->code,
        ];
    }

    private function fromTenant(Tenant $t): array
    {
        $pid = $this->pid();
        $rental = Rental::with('room')->where('tenant_id', $t->id)->latest('id')->firstOrFail();
        $deposit = (int) $rental->deposit_amount;

        return $this->base($pid) + [
            'blank' => true, 'names' => array_values(array_filter([$t->name, $rental->co_occupant_name])), 'birthPlace' => $t->birth_place,
            'birthDate' => $t->birth_date ? Fmt::date($t->birth_date, 'j F Y') : null, 'originAddress' => $t->address, 'idNumber' => $t->id_number,
            'phone' => Credentials::username((string) $t->phone), 'religion' => $t->religion, 'job' => $this->job($t->job), 'institution' => $t->institution,
            'emergency' => ['name' => $t->emergency_name, 'relation' => $t->emergency_relation, 'phone' => $t->emergency_phone ? Credentials::username((string) $t->emergency_phone) : null, 'address' => $t->emergency_address],
            'room' => $rental->room->code, 'start' => Fmt::date($rental->start_date, 'j F Y'), 'end' => null, 'rate' => 'Rp ' . number_format((int) $rental->rate, 0, ',', '.'),
            'deposit' => Terbilang::money($deposit), 'mode' => 'monthly', 'payment' => null,
            'rules' => Rules::forOccupants((int) $rental->occupants, Terbilang::money($deposit)),
            'date' => null, 'signature' => null, 'ownerSignature' => null, 'consent' => null, 'code' => null,
        ];
    }
}
