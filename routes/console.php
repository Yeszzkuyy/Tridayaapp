<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('schedules:remind')->everyMinute();
Schedule::command('followups:remind')->daily();
Schedule::command('leads:overdue')->hourly();
Schedule::command('meetings:remind')->dailyAt('17:00');
Schedule::command('proposals:expire')->dailyAt('01:30');

// Dokumen di Trash dihapus permanen setelah 14 hari (dihitung dari deleted_at).
Schedule::command('documents:purge-trash')->hourly();

// Sinkron Google Calendar dimatikan sementara sampai OAuth tersambung lagi.
// Schedule::command('gcal:sync')->everyFiveMinutes()->withoutOverlapping();

// Antrean diproses oleh worker permanen Supervisor (3dyapp-worker), bukan lewat
// penjadwal, agar tidak ada dua mekanisme worker yang berjalan bersamaan.
