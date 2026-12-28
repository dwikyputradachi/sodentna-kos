<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Support\CurrentProperty;
use App\Support\Finance\Ledger;
use App\Support\Finance\CashflowSummary;
use App\Support\Settings;
use App\Support\Finance\InventoryReport;
use App\Support\Finance\Period;
use App\Support\Finance\PdfDocument;
use App\Support\Finance\SimpleXlsx;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    private function data(Request $r, bool $detail = true): array
    {
        $pid = CurrentProperty::id() ?? abort(403, 'Akun Anda belum terhubung ke properti.');
        $p = Period::resolve($r);
        $st = Ledger::statement($pid, $p['from'], $p['to']);
        $live = $st['entries']->reject(fn ($x) => $x['void']);

        $data = [
            'outgoing' => CashflowSummary::outgoing($st),
            'p' => $p, 'st' => $st, 'property' => Property::findOrFail($pid),
        ] + CashflowSummary::coverage($p, Settings::get($pid, 'opening_date'));

        if (! $detail) {
            return $data;
        }

        $stockMoves = InventoryReport::movements($pid, $p);
        return $data + [
            'stockMoves' => $stockMoves, 'stockSummary' => InventoryReport::summary($stockMoves),
            'live' => $live,
            'byCategory' => $live->where('kind', 'expense')->groupBy('category')->map(fn ($g) => (int) $g->sum('out'))->sortDesc(),
        ];
    }

    public function show(Request $r)
    {
        return view('owner.reports', $this->data($r));
    }

    public function print(Request $r)
    {
        $data = $this->data($r);
        if ($r->boolean('unduh')) {
            return PdfDocument::download('owner.report-print', $data + ['pdf' => true], 'Laporan-Cashflow-'.$data['p']['key']);
        }
        return view('owner.report-print', $data);
    }

    public function excel(Request $r)
    {
        $d = $this->data($r, false);
        $t = $d['st']['totals'];

        $summary = [
            [['b', 'Cashflow — '.$d['property']->name]],
            ['Periode', $d['p']['label']],
            [],
            [['b', 'Keterangan'], ['b', 'Jumlah (Rp)']],
            ['Saldo awal', $d['balanceAvailable'] ? $d['st']['opening'] : 'Belum tersedia'],
            [['b', 'Total uang masuk (sewa + deposit)'], $t['in']],
            [['b', 'Total uang keluar'], $t['out']],
            [['b', 'Saldo akhir'], $d['balanceAvailable'] ? $d['st']['closing'] : 'Belum tersedia'],
            [],
            [['b', 'Rincian uang keluar (bagian dari total)']],
        ];

        foreach ($d['outgoing'] as $category => $amount) {
            $summary[] = [$category, $amount];
        }
        if (! $d['outgoing']) {
            $summary[] = ['Tidak ada pengeluaran', 0];
        }
        if ($d['coverageNote']) {
            $summary[] = [];
            $summary[] = ['Catatan saldo awal', $d['coverageNote']];
        }

        return (new SimpleXlsx())
            ->addSheet('Cashflow', $summary, [48, $d['coverageNote'] ? 95 : 29])
            ->download('Cashflow-'.$d['p']['key'].'.xlsx');
    }
}
