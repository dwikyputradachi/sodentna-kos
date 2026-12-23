<?php

namespace App\Models;

use App\Models\Concerns\BelongsToProperty;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryMovement extends Model
{
    use BelongsToProperty;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['moved_on' => 'date'];
    }

    protected static function booted(): void
    {
        static::creating(function ($movement) {
            $movement->moved_on ??= now('Asia/Jakarta')->toDateString();
            if ($movement->inventory_item_id && ! $movement->item_ref) {
                $item = InventoryItem::withoutGlobalScopes()->where('property_id', $movement->property_id)->findOrFail($movement->inventory_item_id);
                $movement->item_ref = $item->id;
                $movement->item_name = $item->name;
                $movement->item_unit = $item->unit;
            }
        });
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function displayName(): string
    {
        return $this->item?->name ?? $this->item_name ?? 'Barang';
    }

    public function displayUnit(): string
    {
        return $this->item?->unit ?? $this->item_unit ?? 'pcs';
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(MaintenanceRecord::class, 'maintenance_record_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
