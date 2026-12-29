<?php

namespace App\Support;

use App\Models\Invoice;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class InvoiceState
{
    /** @return array{key:string,label:string,action:?string} action = reminder|due|overdue|null */
    public static function of(Invoice $i, ?CarbonInterface $today = null): array
    {
        $today ??= Carbon::today(BillingSchedule::TZ);

        if ($i->status === 'paid') return ['key' => 'paid', 'label' => 'Lunas', 'action' => null];
        if ($i->status === 'void') return ['key' => 'void', 'label' => 'Dibatalkan', 'action' => null];

        if ($i->exists && $i->pendingProof) return ['key' => 'review', 'label' => 'Menunggu Verifikasi', 'action' => null];

        $due = Carbon::parse($i->exists ? $i->effectiveDue()->toDateString() : $i->due_date->toDateString(), BillingSchedule::TZ);
        $days = (int) $today->diffInDays($due, false); // due - today

        return match (true) {
            $days < 0 => ['key' => 'overdue', 'label' => 'Terlambat', 'action' => 'overdue'],
            $days === 0 => ['key' => 'due', 'label' => 'Jatuh Tempo', 'action' => 'due'],
            $days <= 3 => ['key' => 'h3', 'label' => 'H-3', 'action' => 'reminder'],
            default => ['key' => 'later', 'label' => 'Belum Jatuh Tempo', 'action' => null],
        };
    }
}