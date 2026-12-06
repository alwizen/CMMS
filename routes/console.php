<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// WO preventif otomatis. Command keluar tanpa membuat apa pun bila toggle
// "Buat Work Order Otomatis" di Site Setting masih nonaktif (default).
Schedule::command('work-orders:generate-scheduled')
    ->dailyAt('00:05')
    ->withoutOverlapping();

// Inspection bulanan HSSE otomatis. Command keluar tanpa membuat apa pun bila
// toggle "Buat Inspection HSSE Otomatis" di Site Setting masih nonaktif atau
// belum tanggal generate.
Schedule::command('hsse:generate-monthly')
    ->dailyAt('00:10')
    ->withoutOverlapping();

// Pengingat WO overdue: koordinator/pool fungsi tiap hari, eskalasi ke
// SPV MOS setelah beberapa hari (konfigurasi di config/maintenance.php).
Schedule::command('work-orders:notify-overdue')
    ->dailyAt('08:00')
    ->withoutOverlapping();

// Backup harian DB + file ke disk BACKUP_DISK, bersihkan retensi, lalu cek
// kesehatan backup. Notifikasi sukses/gagal dikirim ke BACKUP_NOTIFICATION_EMAIL.
Schedule::command('backup:clean')
    ->dailyAt('01:30')
    ->withoutOverlapping();

Schedule::command('backup:run')
    ->dailyAt('01:45')
    ->withoutOverlapping();

Schedule::command('backup:monitor')
    ->dailyAt('02:00')
    ->withoutOverlapping();
