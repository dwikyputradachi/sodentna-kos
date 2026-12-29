<?php

namespace App\Models;

use App\Models\Concerns\BelongsToProperty;
use App\Support\Owner\Fmt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Invoice extends Model
{
    use BelongsToProperty;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['period_start' => 'date', 'period_end' => 'date', 'due_date' => 'date', 'paid_at' => 'datetime', 'deposit_due_date' => 'date'];
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class)->whereNull('voided_at')->orderByDesc('id');
    }

    public function payments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Payment::class)->whereNull('voided_at')->orderBy('id');
    }

    public function remainingRent(): int
    {
        return max(0, (int) $this->rent_amount - (int) $this->payments->sum('rent_amount'));
    }

    public function remainingDeposit(): int
    {
        return max(0, (int) $this->deposit_amount - (int) $this->payments->sum('deposit_amount'));
    }

    public function remaining(): int
    {
        return $this->status === 'void' ? 0 : $this->remainingRent() + $this->remainingDeposit();
    }

    public function effectiveDue()
    {
        return $this->deposit_due_date && $this->remainingRent() === 0 && $this->remainingDeposit() > 0
            ? $this->deposit_due_date : $this->due_date;
    }

    public function paidLate(): bool
    {
        if ($this->status !== 'paid') return false;
        $rentOnTime = $this->payments->filter(fn ($p) => $p->paid_on->toDateString() <= $this->due_date->toDateString())->sum('rent_amount');
        $depositDeadline = ($this->deposit_due_date ?? $this->due_date)->toDateString();
        $depositOnTime = $this->payments->filter(fn ($p) => $p->paid_on->toDateString() <= $depositDeadline)->sum('deposit_amount');
        return $rentOnTime < $this->rent_amount || $depositOnTime < $this->deposit_amount;
    }

    public function refreshPaymentStatus(): void
    {
        $this->unsetRelation('payments');
        $paid = $this->remaining() === 0;
        $this->update(['status' => $paid ? 'paid' : 'unpaid', 'paid_at' => $paid ? now() : null]);
    }

    public function pendingProof(): HasOne
    {
        return $this->hasOne(TransferProof::class)->where('status', 'pending');
    }

    public function latestProof(): HasOne
    {
        return $this->hasOne(TransferProof::class)->latestOfMany();
    }

    public function periodLabel(): string
    {
        return match ($this->kind) {
            'first' => 'Pembayaran awal',
            'daily' => Fmt::date($this->period_start) . ' – ' . Fmt::date($this->period_end),
            default => Fmt::date($this->period_start, 'F Y'),
        };
    }
}
