<?php

namespace App\Models;

use App\Models\Concerns\BelongsToProperty;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaintenanceRecord extends Model
{
    use BelongsToProperty;

    public const CATEGORIES = ['AC & listrik', 'Air & kamar mandi', 'Pintu & jendela', 'Lampu', 'Furnitur', 'Dinding & cat', 'Lainnya'];
    public const SEVERITIES = ['low' => 'Ringan', 'medium' => 'Sedang', 'high' => 'Berat'];
    public const CAUSES = ['unknown' => 'Belum diketahui', 'normal_wear' => 'Keausan normal', 'tenant' => 'Kelalaian penghuni', 'facility' => 'Kerusakan fasilitas', 'other' => 'Lainnya'];
    public const STATUSES = ['reported' => 'Dilaporkan', 'in_progress' => 'Dikerjakan', 'done' => 'Selesai', 'cancelled' => 'Dibatalkan'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['reported_on' => 'date', 'started_on' => 'date', 'completed_on' => 'date', 'photos' => 'array', 'blocked_room' => 'boolean', 'charge_deposit' => 'boolean'];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function code(): string
    {
        return 'MNT-' . str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['reported', 'in_progress'], true);
    }
}
