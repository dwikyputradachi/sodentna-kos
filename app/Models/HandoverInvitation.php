<?php

namespace App\Models;

use App\Models\Concerns\BelongsToProperty;
use App\Support\Finance\DepositBalance;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

class HandoverInvitation extends Model
{
    use BelongsToProperty;

    protected $guarded = ['id'];
    protected $hidden = ['phone'];

    protected function casts(): array
    {
        return ['handed_over_on' => 'date', 'next_due_date' => 'date', 'expires_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function rental() { return $this->belongsTo(Rental::class); }
    public function application() { return $this->hasOne(RentalApplication::class); }

    public function link(): string
    {
        return URL::temporarySignedRoute('site.handover.apply', $this->expires_at, ['invitation' => $this->id]);
    }

    public function matches(Rental $lease): bool
    {
        return $lease->id === $this->rental_id && $lease->property_id === $this->property_id
            && $lease->room_id === $this->room_id && $lease->mode === 'monthly' && $lease->status === 'active'
            && ! $lease->outgoingHandover()->withoutGlobalScopes()->exists()
            && (int) $lease->rate === (int) $this->rate && (int) $lease->occupants === (int) $this->occupants
            && (int) $lease->deposit_amount === (int) $this->deposit_amount
            && DepositBalance::received($lease) === (int) $this->deposit_amount;
    }
}
