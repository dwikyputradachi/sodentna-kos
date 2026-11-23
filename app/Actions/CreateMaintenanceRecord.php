<?php

namespace App\Actions;

use App\Models\MaintenanceRecord;
use App\Models\Rental;
use App\Models\Room;
use App\Models\RoomStatusLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateMaintenanceRecord
{
    /** $d: room_id, title, category, severity?, cause?, description?, reported_on?, request_id?, block_room?, photos? */
    public function handle(array $d, User $by, string $byType = 'owner'): MaintenanceRecord
    {
        return DB::transaction(function () use ($d, $by, $byType) {
            $room = Room::lockForUpdate()->findOrFail($d['room_id']);
            // Who lived there at the time of the report: this is what makes the per-tenant history possible.
            $rental = Rental::where('room_id', $room->id)->whereIn('status', ['active', 'pending_checkout'])->latest('id')->first();
            $block = ! empty($d['block_room']) && $byType === 'owner' && $room->status === 'available';

            $rec = MaintenanceRecord::create([
                'property_id' => $room->property_id, 'request_id' => $d['request_id'] ?? null, 'room_id' => $room->id, 'rental_id' => $rental?->id,
                'title' => $d['title'], 'category' => $d['category'], 'severity' => $d['severity'] ?? 'medium', 'cause' => $d['cause'] ?? 'unknown',
                'description' => $d['description'] ?? null, 'reported_on' => $d['reported_on'] ?? now('Asia/Jakarta')->toDateString(),
                'reported_by_type' => $byType, 'reported_by' => $by->id, 'status' => 'reported', 'blocked_room' => $block, 'photos' => $d['photos'] ?? null,
            ]);

            if ($block) {
                $room->update(['status' => 'maintenance']);
                RoomStatusLog::create(['property_id' => $room->property_id, 'room_id' => $room->id, 'from_status' => 'available', 'to_status' => 'maintenance',
                    'note' => 'Perbaikan ' . $rec->code(), 'user_id' => $by->id]);
            }

            return $rec;
        });
    }
}
