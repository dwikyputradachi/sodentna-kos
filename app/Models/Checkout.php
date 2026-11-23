<?php

namespace App\Models;

use App\Models\Concerns\BelongsToProperty;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Checkout extends Model
{
    use BelongsToProperty;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['planned_end' => 'date', 'inspection_date' => 'date', 'photos' => 'array', 'finalized_at' => 'datetime'];
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }

    public function damages(): HasMany
    {
        return $this->hasMany(CheckoutDamage::class)->orderBy('id');
    }

    public function settlement(): HasOne
    {
        return $this->hasOne(DepositSettlement::class);
    }

    /** Settlement maths in one place: refund = deposit minus damage, never below zero. */
    public function calc(): array
    {
        $deposit = (int) $this->rental->deposit_amount;
        $damage = (int) $this->damages->sum('cost');
        $deducted = min($damage, $deposit);

        return ['deposit' => $deposit, 'damage' => $damage, 'deducted' => $deducted, 'refund' => $deposit - $deducted, 'shortfall' => max(0, $damage - $deposit)];
    }
}
