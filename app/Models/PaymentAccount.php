<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentAccount extends Model
{
    protected $fillable = ['property_id', 'bank', 'account', 'holder', 'changed_by'];

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    /** Newest saved account takes precedence over the old .env configuration. */
    public static function current(int $propertyId): ?self
    {
        return self::where('property_id', $propertyId)->latest('id')->first()
            ?? self::legacy($propertyId);
    }

    public static function legacy(int $propertyId): ?self
    {
        if ($propertyId <= 0 || $propertyId !== (int) config('sodentna.property_id')
            || ! filled(config('sodentna.bank')) || ! filled(config('sodentna.holder'))
            || ! preg_match('/^[0-9]{5,30}$/D', (string) config('sodentna.account'))) {
            return null;
        }

        return new self([
            'property_id' => $propertyId,
            'bank' => config('sodentna.bank'),
            'account' => (string) config('sodentna.account'),
            'holder' => config('sodentna.holder'),
        ]);
    }
}
