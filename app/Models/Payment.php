<?php

namespace App\Models;

use App\Models\Concerns\BelongsToProperty;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Payments are never edited or deleted; corrections will be reversal entries (finance phase). */
class Payment extends Model
{
    use BelongsToProperty;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['paid_on' => 'date', 'voided_at' => 'datetime', 'deposit_due_snapshot' => 'date'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function receipt(): HasOne
    {
        return $this->hasOne(Receipt::class);
    }

    public function proof(): HasOne
    {
        return $this->hasOne(TransferProof::class)->where('status', 'approved');
    }

    public function methodLabel(): string
    {
        return $this->method === 'cash' ? 'Tunai' : 'Transfer';
    }
}
