<?php

namespace App\Actions;

use App\Models\MaintenanceRecord;
use App\Models\Room;
use App\Models\RoomStatusLog;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class MaintenanceWorkflow
{
    public function start(MaintenanceRecord $rec, User $by): void
    {
        $this->move($rec, ['reported'], 'in_progress', ['started_on' => now('Asia/Jakarta')->toDateString()], $by, false);
    }

    public function complete(MaintenanceRecord $rec, User $by): void
    {
        $this->move($rec, ['reported', 'in_progress'], 'done', ['completed_on' => now('Asia/Jakarta')->toDateString()], $by, true);
    }

    public function cancel(MaintenanceRecord $rec, User $by): void
    {
        $this->move($rec, ['reported', 'in_progress'], 'cancelled', [], $by, true);
    }

    private function move(MaintenanceRecord $rec, array $from, string $to, array $extra, User $by, bool $release): void
    {
        DB::transaction(function () use ($rec, $from, $to, $extra, $by, $release) {
            $r = MaintenanceRecord::lockForUpdate()->findOrFail($rec->id);
            if (! in_array($r->status, $from, true)) throw new DomainException('Status tiket tidak dapat diubah dari "' . $r->statusLabel() . '".');

            $r->update(['status' => $to] + $extra);

            // The room we blocked for this repair becomes available again.
            if ($release && $r->blocked_room) {
                $room = Room::lockForUpdate()->find($r->room_id);
                if ($room && $room->status === 'maintenance') {
                    $room->update(['status' => 'available']);
                    RoomStatusLog::create(['property_id' => $room->property_id, 'room_id' => $room->id, 'from_status' => 'maintenance', 'to_status' => 'available',
                        'note' => 'Perbaikan ' . $r->code() . ' ' . ($to === 'done' ? 'selesai' : 'dibatalkan'), 'user_id' => $by->id]);
                }
                $r->update(['blocked_room' => false]);
            }
        });
    }
}
