<?php

namespace App\Models;

use App\Models\Concerns\BelongsToProperty;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    use BelongsToProperty;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class)->orderByDesc('id');
    }

    /** Reorder rule: at or below the minimum is "Menipis"; zero or less is "Habis". */
    public function status(): string
    {
        if ($this->stock <= 0) return 'Habis';

        return $this->min_stock > 0 && $this->stock <= $this->min_stock ? 'Menipis' : 'Aman';
    }
}
