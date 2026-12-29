<?php

namespace App\Support\Finance;

use App\Models\Payment;
use App\Models\Property;
use App\Support\BillingSchedule;
use App\Support\Owner\Fmt;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class MonthlyDocuments
{
    public static function month(Request $request): array
    {
        $data = $request->validate(['bulan' => ['nullable', 'date_format:Y-m']]);
        $key = $data['bulan'] ?? Carbon::today(BillingSchedule::TZ)->format('Y-m');
        $from = Carbon::createFromFormat('!Y-m', $key, BillingSchedule::TZ);

        return ['key' => $key, 'from' => $from, 'to' => $from->copy()->endOfMonth()->startOfDay(), 'label' => Fmt::date($from, 'F Y')];
    }

    public static function query(int $pid, array $month): Builder
    {
        return Payment::query()->where('payments.property_id', $pid)
            ->whereBetween('paid_on', [$month['from']->toDateString(), $month['to']->toDateString()])
            ->with(['receipt', 'proof', 'invoice.rental.tenant', 'invoice.rental.room'])
            ->orderByDesc('paid_on')->orderByDesc('id');
    }

    public static function proofStatus(Payment $payment): string
    {
        if ($payment->method === 'cash') {
            return 'Tunai — tidak perlu bukti transfer';
        }
        if (! $payment->proof) {
            return 'Tidak ada bukti di website';
        }

        return Storage::disk('local')->exists($payment->proof->path) ? 'Tersedia' : 'Berkas bukti tidak ditemukan';
    }

    public static function workbook(Property $property, array $month, Collection $payments): SimpleXlsx
    {
        $live = $payments->whereNull('voided_at');
        $statement = Ledger::statement($property->id, $month['from'], $month['to']);
        $summary = [
            [['b', 'Rekap Pembayaran — '.$property->name]],
            ['Periode pembayaran', $month['label']],
            ['Dibuat (WIB)', now()->timezone(BillingSchedule::TZ)->format('d/m/Y H:i')],
            ['Catatan', 'Arsip sesuai data saat diunduh. Unduh ulang jika ada koreksi.'],
            [],
            ['Jumlah pembayaran sah', $live->count()],
            ['Tunai', (int) $live->where('method', 'cash')->sum('amount')],
            ['Transfer', (int) $live->where('method', 'transfer')->sum('amount')],
            ['Total pembayaran sah', (int) $live->sum('amount')],
            ['Pembayaran dibatalkan (tidak dihitung)', $payments->whereNotNull('voided_at')->count()],
            [],
            [['b', 'Ringkasan Buku Kas']],
            ['Saldo awal', $statement['opening']],
            ['Kas masuk', $statement['totals']['in']],
            ['Kas keluar', $statement['totals']['out']],
            ['Saldo akhir', $statement['closing']],
            ['Pendapatan sewa', $statement['totals']['rent']],
            ['Titipan deposit', $statement['totals']['deposit']],
        ];
        $rows = [[['b', 'Tanggal bayar'], ['b', 'Kuitansi'], ['b', 'Tagihan'], ['b', 'Penghuni'], ['b', 'Kamar'], ['b', 'Periode sewa'],
            ['b', 'Metode'], ['b', 'Sewa'], ['b', 'Deposit'], ['b', 'Jumlah'], ['b', 'Status'], ['b', 'Tanggal pembatalan (WIB)'], ['b', 'Alasan pembatalan'], ['b', 'Bukti transfer'], ['b', 'Catatan kuitansi']]];
        foreach ($payments as $payment) {
            $invoice = $payment->invoice;
            $rows[] = [$payment->paid_on, $payment->receipt?->number ?? 'Tidak tersedia', $invoice->number, $invoice->rental->tenant->name,
                (string) $invoice->rental->room->code, $invoice->periodLabel(), $payment->methodLabel(), (int) $payment->rent_amount,
                (int) $payment->deposit_amount, (int) $payment->amount, $payment->voided_at ? 'Dibatalkan' : ($invoice->status === 'paid' ? 'Lunas' : 'Diterima sebagian'),
                $payment->voided_at?->copy()->timezone(BillingSchedule::TZ)->format('d/m/Y H:i'), $payment->void_reason, self::proofStatus($payment), $payment->receipt?->note];
        }
        $ledger = [[['b', 'Tanggal'], ['b', 'Keterangan'], ['b', 'Kategori'], ['b', 'Referensi'], ['b', 'Masuk'], ['b', 'Keluar'], ['b', 'Saldo'], ['b', 'Status'], ['b', 'Alasan pembatalan']]];
        foreach ($statement['entries'] as $entry) {
            $ledger[] = [$entry['date'], $entry['desc'], $entry['category'], (string) $entry['ref'],
                $entry['void'] ? 0 : $entry['in'], $entry['void'] ? 0 : $entry['out'], $entry['balance'], $entry['void'] ? 'Dibatalkan' : 'Sah', $entry['void_reason']];
        }

        return InventoryReport::addSheets((new SimpleXlsx())->addSheet('Ringkasan', $summary, [43, 65])
            ->addSheet('Pembayaran', $rows, [15, 23, 23, 32, 12, 23, 14, 17, 17, 17, 16, 24, 42, 40, 60])
            ->addSheet('Mutasi Kas', $ledger, [15, 65, 28, 23, 17, 17, 17, 16, 42]), InventoryReport::movements($property->id, $month));
    }
}
