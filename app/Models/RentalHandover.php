<?php

namespace App\Models;

use App\Models\Concerns\BelongsToProperty;
use Illuminate\Database\Eloquent\Model;

class RentalHandover extends Model
{
    use BelongsToProperty;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['handed_over_on' => 'date', 'next_due_date' => 'date'];
    }

    public function predecessor() { return $this->belongsTo(Rental::class, 'from_rental_id'); }
    public function successor() { return $this->belongsTo(Rental::class, 'to_rental_id'); }
}
