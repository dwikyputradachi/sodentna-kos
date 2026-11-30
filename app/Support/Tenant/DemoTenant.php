<?php

namespace App\Support\Tenant;

use App\Support\Owner\DemoData;
use Carbon\Carbon;

/** DEV-ONLY demo data for the tenant portal. Replace with queries scoped to the authenticated tenant. */
class DemoTenant
{
    public const OWNER_WA = '081364449270';

    public static function profile(): array
    {
        return [
            'name' => 'Alma Rikhafinata', 'email' => 'alma@example.com', 'phone' => '081234567001',
            'emergency_name' => 'Ibu Rina', 'emergency_phone' => '081200000011', 'emergency_rel' => 'Ibu',
            'ktp_masked' => '3171••••••••0001',
        ];
    }

    public static function rental(): array
    {
        $t = DemoData::today();
        return [
            'room' => '101', 'floor' => 'Lantai 1', 'type' => 'Standar', 'mode' => 'Bulanan', 'rent' => 1500000, 'deposit' => 500000,
            'start' => $t->copy()->subMonths(3)->startOfMonth(), 'end' => $t->copy()->addMonths(9)->endOfMonth(),
        ];
    }

    public static function invoices(): array
    {
        $t = DemoData::today();
        $i = fn ($no, $off, $db, $amt = 1500000) => [
            'no' => $no, 'tenant' => 'Alma Rikhafinata', 'room' => '101', 'phone' => '081234567001', 'amount' => $amt,
            'due' => $t->copy()->addDays($off), 'period' => \App\Support\Owner\Fmt::date($t->copy()->addDays($off), 'F Y'), 'db' => $db,
        ];
        return [$i('INV-2611-101', 2, 'unpaid')];
    }

    public static function payments(): array
    {
        $t = DemoData::today();
        $p = fn ($m, $off, $no) => ['period' => \App\Support\Owner\Fmt::date($t->copy()->subMonths($m), 'F Y'), 'paid' => $t->copy()->subMonths($m)->subDays($off), 'amount' => 1500000, 'receipt' => $no, 'method' => 'Transfer'];
        return [$p(1, 3, '110/KSA/10/2026'), $p(2, 2, '098/KSA/09/2026'), $p(3, 4, '085/KSA/08/2026')];
    }

    /** The owner's printed rules (1 person). Tenants see the exact version they signed in the portal. */
    public static function rules(): array
    {
        return \App\Support\Kos\Rules::forOccupants(1, 'Rp500.000 (lima ratus ribu rupiah)');
    }
}
