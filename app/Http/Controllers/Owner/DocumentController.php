<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Property;
use App\Support\CurrentProperty;
use App\Support\Finance\MonthlyDocuments;
use App\Support\Finance\MonthlyArchive;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $pid = CurrentProperty::id() ?? abort(403, 'Akun Anda belum terhubung ke properti.');
        $month = MonthlyDocuments::month($request);
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'metode' => ['nullable', 'in:cash,transfer']]);
        $q = trim($data['q'] ?? '');
        $method = $data['metode'] ?? '';
        $query = MonthlyDocuments::query($pid, $month);
        $live = (clone $query)->whereNull('voided_at')->reorder()->toBase()
            ->selectRaw('method, count(*) as count, sum(amount) as total')->groupBy('method')->get()->keyBy('method');

        if ($q !== '') {
            $query->where(fn ($w) => $w->whereHas('receipt', fn ($x) => $x->where('number', 'like', "%$q%"))
                ->orWhereHas('invoice.rental.tenant', fn ($x) => $x->where('name', 'like', "%$q%"))
                ->orWhereHas('invoice.rental.room', fn ($x) => $x->where('code', 'like', "%$q%")));
        }
        if ($method !== '') {
            $query->where('method', $method);
        }

        return view('owner.documents', ['payments' => $query->paginate(20)->withQueryString(), 'q' => $q,
            'month' => $month, 'method' => $method, 'cash' => (int) ($live->get('cash')->total ?? 0),
            'transfer' => (int) ($live->get('transfer')->total ?? 0), 'count' => (int) $live->sum('count')]);
    }

    public function excel(Request $request)
    {
        $pid = CurrentProperty::id() ?? abort(403);
        $month = MonthlyDocuments::month($request);

        $disk = Storage::disk('local');
        $disk->makeDirectory(MonthlyArchive::TEMP_DIR);
        $path = $disk->path(MonthlyArchive::TEMP_DIR.'/'.Str::uuid().'.xlsx');
        try {
            DB::transaction(fn () => MonthlyDocuments::workbook(Property::findOrFail($pid), $month, MonthlyDocuments::query($pid, $month)->get())->save($path));

            return response()->download($path, 'Rekap-Pembayaran-'.$month['key'].'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'private, no-store',
            ])->deleteFileAfterSend(true);
        } catch (Throwable $error) {
            if (is_file($path)) {
                unlink($path);
            }
            throw $error;
        }
    }

    public function archive(Request $request, MonthlyArchive $archive)
    {
        $pid = CurrentProperty::id() ?? abort(403);
        $month = MonthlyDocuments::month($request);

        return $archive->download(Property::findOrFail($pid), $month);
    }

    /** Only the public receipt annotation changes; internal payment notes and amounts remain untouched. */
    public function updateNote(Request $request, Payment $payment)
    {
        $pid = CurrentProperty::id() ?? abort(403);
        abort_unless((int) $payment->property_id === $pid, 403);
        $data = $request->validate(['receipt_note' => ['present', 'nullable', 'string', 'max:200']]);

        DB::transaction(function () use ($payment, $pid, $data) {
            $locked = Payment::where('property_id', $pid)->lockForUpdate()->findOrFail($payment->id);
            abort_if($locked->voided_at, 422, 'Kuitansi dibatalkan tidak dapat diubah.');
            $receipt = $locked->receipt()->where('property_id', $pid)->lockForUpdate()->firstOrFail();
            $receipt->update(['note' => $data['receipt_note'] ?? null]);
        });

        return back()->with('ok', 'Catatan kuitansi disimpan. Unduh kembali PDF untuk melihat perubahan.');
    }

    public function destroy(Payment $payment)
    {
        CurrentProperty::id() ?? abort(403, 'Akun Anda belum terhubung ke properti.');

        return back()->withErrors(['doc' => 'Kuitansi tetap disimpan sebagai riwayat, termasuk pembayaran yang dibatalkan.']);
    }
}
