<?php

use App\Models\PasswordResetOtp;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('model:prune', [
    '--model' => [PasswordResetOtp::class],
])->daily()->withoutOverlapping();

// Pengingat otomatis acara Posyandu (Orang Tua & Kader) — zona waktu WIB
Schedule::command('jadwal:send-reminders', ['--stage' => 'hari_h'])
    ->dailyAt('06:30')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::command('jadwal:send-reminders', ['--stage' => 'h3'])
    ->dailyAt('08:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::command('jadwal:send-reminders', ['--stage' => 'h1'])
    ->dailyAt('19:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
