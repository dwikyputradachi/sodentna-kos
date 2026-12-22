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
    public function handle(array $data, User $by, string $source = 'owner'): MaintenanceRecord
    {
        return DB::transaction(function () use ($data, $by, $source) {
            $room = Room::lockForUpdate()->findOrFail($data['room_id']);
            $fromTenant = $source === 'tenant';
            $reported = $data['reported_on'] ?? now('Asia/Jakarta')->toDateString();
            $rental = Rental::where('property_id', $room->property_id)
                ->where('room_id', $room->id)
                ->whereIn('status', ['active', 'pending_checkout'])
                ->when($fromTenant, fn ($q) => $q->whereHas('tenant', fn ($t) => $t->where('user_id', $by->id)))
                ->when(! $fromTenant, fn ($q) => $q->whereDate('start_date', '<=', $reported))
                ->latest('id')->first();
            abort_if($fromTenant && ! $rental, 403);
            $requestId = $data['request_id'] ?? null;
            if ($requestId) {
                $prior = MaintenanceRecord::where('property_id', $room->property_id)->where('request_id', $requestId)->first();
                if ($prior) {
                    abort_unless((int) $prior->reported_by === (int) $by->id, 403);

                    return $prior;
                }
            }

            $block = ! $fromTenant && ! empty($data['block_room']) && $room->status === 'available';
            $record = MaintenanceRecord::create([
                'property_id' => $room->property_id,
                'room_id' => $room->id,
                'rental_id' => $rental?->id,
                'request_id' => $requestId ?: null,
                'title' => $data['title'],
                'category' => $data['category'],
                'severity' => $data['severity'] ?? 'medium',
                'cause' => $data['cause'] ?? 'unknown',
                'description' => $data['description'] ?? null,
                'photos' => $data['photos'] ?? null,
                'reported_on' => $reported,
                'reported_by' => $by->id,
                'reported_by_type' => $fromTenant ? 'tenant' : 'owner',
                'blocked_room' => $block,
                'status' => 'reported',
            ]);

            if ($block) {
                $room->update(['status' => 'maintenance']);
                RoomStatusLog::create([
                    'property_id' => $room->property_id,
                    'room_id' => $room->id,
                    'from_status' => 'available',
                    'to_status' => 'maintenance',
                    'note' => 'Perbaikan '.$record->code(),
                    'user_id' => $by->id,
                ]);
            }

            return $record;
        });
    }
}
