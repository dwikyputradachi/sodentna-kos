<?php

namespace App\Models;

use App\Models\Concerns\BelongsToProperty;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransferProof extends Model
{
    use BelongsToProperty;

    protected $guarded = ['id'];

    protected $hidden = ['path'];

    protected $attributes = ['status' => 'pending', 'open_slot' => true];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public static function bankReady(int $propertyId): bool
    {
        return PaymentAccount::current($propertyId) !== null;
    }
}
