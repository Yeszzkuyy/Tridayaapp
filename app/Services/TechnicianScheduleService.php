<?php

namespace App\Services;

use App\Models\TechnicianSchedule;
use App\Models\User;
use App\Notifications\TechnicianScheduleAssignedNotification;
use App\Notifications\TechnicianScheduleChangedNotification;
use Illuminate\Support\Facades\Log;

/**
 * CRUD jadwal teknisi lokal + notifikasi.
 *
 * Integrasi Google Calendar sudah dihapus; jadwal hanya disimpan di
 * database aplikasi dan kalender Google dikelola manual lewat embed.
 */
class TechnicianScheduleService
{
    public function createSchedule(User $user, array $data): TechnicianSchedule
    {
        $technicianIds = array_values(array_unique(array_map('intval', $data['technician_ids'] ?? [])));
        unset($data['technician_ids']);

        if (! array_key_exists('technician_user_id', $data)) {
            $data['technician_user_id'] = $technicianIds[0] ?? null;
        }

        $schedule = new TechnicianSchedule(array_merge($data, ['user_id' => $user->id]));
        $schedule->save();
        $schedule->technicians()->sync($technicianIds);

        foreach ($schedule->technicians as $technician) {
            $this->notifyTechnician($technician, $user, new TechnicianScheduleAssignedNotification($schedule));
        }

        return $schedule;
    }

    public function updateSchedule(TechnicianSchedule $schedule, array $data): TechnicianSchedule
    {
        $editor = auth()->user();

        $oldTechnicianIds = $schedule->technicians()->pluck('users.id')->map(fn ($id) => (int) $id)->all();
        $newTechnicianIds = array_values(array_unique(array_map('intval', $data['technician_ids'] ?? $oldTechnicianIds)));
        unset($data['technician_ids']);

        $change = ($data['status'] ?? $schedule->status) === 'cancelled' ? 'cancelled' : 'updated';
        $startChanged = isset($data['start_at']) && ! $schedule->start_at->equalTo($data['start_at']);
        $reminderChanged = array_key_exists('reminder_minutes', $data)
            && TechnicianSchedule::normalizeReminderValue($data['reminder_minutes']) !== $schedule->reminder_minutes;

        $schedule->update(array_merge($data, [
            'reminder_sent_at' => ($startChanged || $reminderChanged) ? null : $schedule->reminder_sent_at,
        ]));

        $schedule->technicians()->sync($newTechnicianIds);
        $schedule->refresh();

        $notified = [];

        foreach ($newTechnicianIds as $id) {
            if (! in_array($id, $oldTechnicianIds, true)) {
                $this->notifyTechnician(User::find($id), $editor,
                    new TechnicianScheduleAssignedNotification($schedule), $notified);
            }
        }

        foreach ($oldTechnicianIds as $id) {
            if (! in_array($id, $newTechnicianIds, true)) {
                $this->notifyTechnician(User::find($id), $editor,
                    new TechnicianScheduleChangedNotification($schedule, $change), $notified);
            }
        }

        foreach ($schedule->technicians as $technician) {
            $this->notifyTechnician($technician, $editor,
                new TechnicianScheduleChangedNotification($schedule, $change), $notified);
        }

        $this->notifyTechnician($schedule->owner, $editor,
            new TechnicianScheduleChangedNotification($schedule, $change), $notified);

        return $schedule;
    }

    public function deleteSchedule(TechnicianSchedule $schedule): void
    {
        $deleter = auth()->user();
        $technicians = $schedule->technicianList();
        $owner = $schedule->owner;
        $notified = [];

        foreach ($technicians as $technician) {
            $this->notifyTechnician($technician, $deleter,
                new TechnicianScheduleChangedNotification($schedule, 'deleted'), $notified);
        }

        $this->notifyTechnician($owner, $deleter,
            new TechnicianScheduleChangedNotification($schedule, 'deleted'), $notified);

        $schedule->delete();
    }

    /**
     * Kirim notifikasi ke teknisi/owner, lewati bila null, bukan penerima
     * yang sah, sama dengan pengirim aksi, atau sudah dinotifikasi.
     * Kegagalan push tidak boleh menggagalkan simpan jadwal.
     */
    private function notifyTechnician(?User $target, ?User $actor, object $notification, array &$notified = []): void
    {
        if (! $target || ! $target->canReceiveScheduleNotification() || ($actor && $target->is($actor)) || in_array($target->id, $notified, true)) {
            return;
        }

        try {
            $target->notify($notification);
            $notified[] = $target->id;
        } catch (\Throwable $e) {
            Log::warning('Notifikasi jadwal teknisi gagal: '.$e->getMessage());
        }
    }
}
